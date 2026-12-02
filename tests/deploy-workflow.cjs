const fs = require('node:fs');
const assert = require('node:assert/strict');
const yaml = fs.readFileSync('.github/workflows/deploy.yml', 'utf8');
for (const guard of ["github.ref == 'refs/heads/main'", "vars.AUTODEPLOY_STAGING == 'true'", "github.event.workflow_run.event == 'push'", "github.event.workflow_run.conclusion == 'success'", 'github.event.workflow_run.head_repository.full_name == github.repository', 'actions/workflows/ci.yml/runs?', 'head_sha=$SHA&event=push&status=success', 'StrictHostKeyChecking=yes', 'IdentitiesOnly=yes', 'cancel-in-progress: false', 'environment: ${{ needs.plan.outputs.environment }}']) assert.ok(yaml.includes(guard), guard);
assert.ok(!yaml.includes('pull_request_target:'));
assert.ok(!yaml.includes('StrictHostKeyChecking=no'));
console.log('PASS: trusted workflow, exact CI revision, environment secrets, pinned host and concurrency guards');
