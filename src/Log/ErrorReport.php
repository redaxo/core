<?php

namespace Redaxo\Core\Log;

use IntlDateFormatter;
use LimitIterator;
use Redaxo\Core\Core;
use Redaxo\Core\Env;
use Redaxo\Core\Exception\InvalidArgumentException;
use Redaxo\Core\Translation\I18n;
use Redaxo\Core\Util\Formatter;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;
use Symfony\Component\Mime\Address;
use Symfony\Component\Mime\Email;
use Throwable;

use function Redaxo\Core\View\escape;
use function sprintf;

use const ENT_HTML5;
use const ENT_QUOTES;
use const FILTER_VALIDATE_INT;

/**
 * Mails the recent errors of the system log to the address defined by the env var `REX_ERROR_EMAIL`.
 *
 * @internal
 */
final class ErrorReport
{
    private function __construct() {}

    public static function send(): void
    {
        $recipient = Env::get('REX_ERROR_EMAIL');
        if (null === $recipient) {
            return;
        }

        $logFile = Logger::getPath();
        $lastSendTime = (int) Core::getConfig('error_report_last_send_time', 0);
        $lastErrors = (string) Core::getConfig('error_report_last_errors', '');
        $currentErrors = '';

        // at most one mail per interval: return before the log file is read
        if (time() - $lastSendTime < self::getInterval()) {
            return;
        }

        if (!is_file($logFile) || !filesize($logFile) || filemtime($logFile) < $lastSendTime) {
            return;
        }

        $file = LogFile::factory($logFile);
        $logevent = false;

        // the styles are added to the html body only, so they don't end up in the plain text body
        $mailStyle = '<style> .errorbg {background: #F6C4AF; } .eventbg {background: #E1E1E1; } td, th {padding: 5px;} table {width: 100%; border: 1px solid #ccc; } th {background: #b00; color: #fff;} td { border: 0; border-bottom: 1px solid #b00;} </style> ';
        $mailBody = '<h2>Error protocol for: ' . escape(Core::getProject()->instanceName) . '</h2>' . "\n";
        $mailBody .= '<table>';
        $mailBody .= '    <thead>';
        $mailBody .= '        <tr>';
        $mailBody .= '            <th>' . I18n::msg('syslog_timestamp') . '</th>';
        $mailBody .= '            <th>' . I18n::msg('syslog_type') . '</th>';
        $mailBody .= '            <th>' . I18n::msg('syslog_message') . '</th>';
        $mailBody .= '            <th>' . I18n::msg('syslog_file') . '</th>';
        $mailBody .= '            <th>' . I18n::msg('syslog_line') . '</th>';
        $mailBody .= '            <th>' . I18n::msg('syslog_url') . '</th>';
        $mailBody .= '        </tr>' . "\n";
        $mailBody .= '    </thead>';
        $mailBody .= '    <tbody>';

        $errorCount = 0;
        $maxErrors = 30;

        /** @var LogEntry $entry */
        foreach (new LimitIterator($file, 0, $maxErrors) as $entry) {
            $data = $entry->getData();
            $time = Formatter::intlDateTime($entry->getTimestamp(), [IntlDateFormatter::SHORT, IntlDateFormatter::MEDIUM]);
            $type = $data[0];
            $message = $data[1];
            $file = $data[2] ?? '';
            $line = $data[3] ?? '';
            $url = $data[4] ?? '';

            $style = '';
            if (false !== stripos($type, 'error') || false !== stripos($type, 'exception') || 'logevent' === $type) {
                $style = ' class="' . (('logevent' === $type) ? 'eventbg' : 'errorbg') . '"';
                $logevent = true;
                $currentErrors .= $entry->getTimestamp() . $type . $message;
                ++$errorCount;
            }

            $mailBody .= '        <tr' . $style . '>';
            $mailBody .= '            <td>' . escape($time) . '</td>';
            $mailBody .= '            <td>' . escape($type) . '</td>';
            $mailBody .= '            <td>' . escape(mb_substr($message, 0, 128)) . '</td>';
            $mailBody .= '            <td>' . escape($file) . '</td>';
            $mailBody .= '            <td>' . escape($line) . '</td>';
            $mailBody .= '            <td>' . escape($url) . '</td>';
            $mailBody .= '        </tr>' . "\n";

            if ($errorCount >= $maxErrors) {
                break;
            }
        }

        $mailBody .= '    </tbody>';
        $mailBody .= '</table>';

        if (!$logevent) {
            return;
        }

        $currentErrorsHash = hash('xxh128', $currentErrors);

        // errors already sent with the last mail
        if ($currentErrorsHash === $lastErrors) {
            return;
        }

        try {
            $mailer = Core::getMailer();

            $email = new Email()
                ->to($recipient)
                ->subject(Core::getProject()->instanceName . ' - Error Report')
                ->html($mailStyle . $mailBody)
                ->text(html_entity_decode(strip_tags($mailBody), ENT_QUOTES | ENT_HTML5, 'UTF-8'));

            if (null !== $mailer->defaultFrom) {
                $email->from(new Address($mailer->defaultFrom->getAddress(), 'REDAXO Error Report'));
            }

            $mailer->send($email);
        } catch (TransportExceptionInterface) {
            // already logged by the mailer, the report is tried again on the next request
            return;
        } catch (Throwable $exception) {
            // a configuration error (e.g. no sender or no MAILER_DSN) would be thrown again on every request, so it is
            // only thrown once per interval
            Core::setConfig('error_report_last_send_time', time());

            throw $exception;
        }

        Core::setConfig('error_report_last_errors', $currentErrorsHash);
        Core::setConfig('error_report_last_send_time', time());
    }

    /**
     * Returns the minimum number of seconds between two error reports, defined by the env var
     * `REX_ERROR_EMAIL_INTERVAL` (default: one hour).
     */
    public static function getInterval(): int
    {
        $interval = Env::get('REX_ERROR_EMAIL_INTERVAL');
        if (null === $interval) {
            return 3600;
        }

        $seconds = filter_var($interval, FILTER_VALIDATE_INT, ['options' => ['min_range' => 0]]);
        if (false === $seconds) {
            throw new InvalidArgumentException(sprintf('The env var "REX_ERROR_EMAIL_INTERVAL" must be a number of seconds, "%s" given.', $interval));
        }

        return $seconds;
    }
}
