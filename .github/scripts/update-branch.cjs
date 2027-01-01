/**
 * Merges the base branch into a pull request and resolves conflicts in generated files, the checks regenerate them
 * after the push.
 *
 * Runs with write access, so nothing from the pull request may be executed or checked out here: the merge only happens
 * in the git object database.
 */
const { execFileSync } = require('node:child_process');

// Always the script of the default branch is used, so it has to contain the generated files of all maintained branches.
// Only files that are completely rebuilt by the checks, manual changes in them would get lost.
const GENERATED_FILES = [
    /^\.tools\/visual-tests\/screenshots\/[\w.-]+\.webp$/,
    // 5.x
    /^redaxo\/src\/addons\/be_style\/(plugins\/redaxo\/)?assets\/css\/styles\.css$/,
    // 6.x
    /^assets\/css\/(backend|bootstrap-compat)\.css$/,
    /^assets\/js\/backend\.js$/,
    /^assets\/fonts\/font-awesome\/(css|webfonts)\/[\w.-]+$/,
];

const MAX_LISTED_FILES = 30;

function git(args, options = {}) {
    return execFileSync('git', args, {
        encoding: 'utf8',
        maxBuffer: 100 * 1024 * 1024,
        ...options,
        env: { ...process.env, ...options.env },
    });
}

function isAncestor(ancestor, commit) {
    try {
        git(['merge-base', '--is-ancestor', ancestor, commit]);
        return true;
    } catch (error) {
        if (error.status === 1) {
            return false;
        }
        throw error;
    }
}

/** Returns the merged tree, and the conflicts as map of paths to their index entries by stage (2: head, 3: base). */
function mergeTree(head, base) {
    let output;
    try {
        output = git(['merge-tree', '--write-tree', '--no-messages', '-z', head, base]);
    } catch (error) {
        // 1: merged with conflicts
        if (error.status !== 1) {
            throw error;
        }
        output = error.stdout;
    }

    const [tree, ...entries] = output.split('\0').filter(Boolean);
    const conflicts = new Map();
    for (const entry of entries) {
        const [, mode, oid, stage, file] = entry.match(/^(\d+) ([0-9a-f]+) ([123])\t(.+)$/s);
        conflicts.set(file, { ...conflicts.get(file), [stage]: { mode, oid } });
    }
    return { tree, conflicts };
}

/** Takes the version of the base branch for all conflicts. */
function resolve(tree, conflicts) {
    git(['read-tree', tree]);
    const entries = [...conflicts].map(([file, { 2: head, 3: base }]) =>
        // A file deleted on one side stays deleted: if it is still needed the checks create it again, but they would
        // not remove an obsolete one
        head && base ? `${base.mode} ${base.oid}\t${file}\0` : `0 ${'0'.repeat(40)}\t${file}\0`,
    );
    git(['update-index', '-z', '--index-info'], { input: entries.join('') });
    return git(['write-tree']).trim();
}

/** Returns the message for the comment, and whether the pull request was updated. */
function update(pull) {
    const head = pull.head.sha;
    git(['fetch', '--quiet', '--no-tags', 'origin', `refs/heads/${pull.base.ref}`, `refs/pull/${pull.number}/head`]);
    const base = git(['rev-parse', 'FETCH_HEAD']).trim();

    if (isAncestor(base, head)) {
        return { message: `Already up to date with \`${pull.base.ref}\`.`, updated: false };
    }

    const { tree, conflicts } = mergeTree(head, base);
    const manual = [...conflicts.keys()].filter((file) => !GENERATED_FILES.some((pattern) => pattern.test(file)));
    if (manual.length) {
        const files = manual.slice(0, MAX_LISTED_FILES).map((file) => `- \`${file.replace(/[`\r\n]/g, '?')}\``);
        if (manual.length > MAX_LISTED_FILES) {
            files.push(`- … and ${manual.length - MAX_LISTED_FILES} more`);
        }
        return {
            message: `Nothing was pushed, these conflicts have to be resolved manually:\n\n${files.join('\n')}`,
            updated: false,
        };
    }

    const mergedTree = conflicts.size ? resolve(tree, conflicts) : tree;
    const commitMessage = `Merge branch '${pull.base.ref}' into ${pull.head.ref}`;
    const commit = git(['commit-tree', mergedTree, '-p', head, '-p', base, '-m', commitMessage]).trim();

    const ref = `refs/heads/${pull.head.ref}`;
    const auth = Buffer.from(`x-access-token:${process.env.BOT_TOKEN}`).toString('base64');
    git(['push', '--quiet', `--force-with-lease=${ref}:${head}`, pull.head.repo.clone_url, `${commit}:${ref}`], {
        // Not as argument, because the arguments are part of the error message
        env: {
            GIT_CONFIG_COUNT: '1',
            GIT_CONFIG_KEY_0: 'http.https://github.com/.extraheader',
            GIT_CONFIG_VALUE_0: `AUTHORIZATION: basic ${auth}`,
        },
    });

    const message = conflicts.size
        ? `Merged \`${pull.base.ref}\` and resolved the conflicts in ${conflicts.size} generated file(s), the checks will update them if necessary.`
        : `Merged \`${pull.base.ref}\`.`;
    return { message, updated: true };
}

module.exports = async ({ github, getOctokit, context, core }) => {
    const repo = context.repo;
    const { issue, comment } = context.payload.client_payload.github.payload;
    const runUrl = `${context.serverUrl}/${repo.owner}/${repo.repo}/actions/runs/${context.runId}`;

    const { data: pull } = await github.rest.pulls.get({ ...repo, pull_number: issue.number });

    let message;
    let updated = false;
    if (pull.state !== 'open' || !pull.head.repo) {
        message = 'The pull request is not open or its repository does not exist anymore.';
    } else if (pull.head.repo.full_name !== pull.base.repo.full_name && !pull.maintainer_can_modify) {
        message = 'Updating is not possible, because "Allow edits by maintainers" is disabled for this pull request.';
    } else {
        try {
            ({ message, updated } = update(pull));
        } catch (error) {
            core.setFailed(error.message);
            message = `Updating failed, nothing was pushed. See the [log](${runUrl}).`;
        }
    }

    const { data: current } = await github.rest.issues.getComment({ ...repo, comment_id: comment.id });
    await github.rest.issues.updateComment({
        ...repo,
        comment_id: comment.id,
        body: `${current.body}\n\n${message}`,
    });

    if (updated) {
        // Minimizing comments would require the full `repo` scope for the bot token
        await getOctokit(process.env.ACTIONS_TOKEN).graphql(
            'mutation($id: ID!) { minimizeComment(input: {subjectId: $id, classifier: RESOLVED}) { clientMutationId } }',
            { id: current.node_id },
        );
    }
};
