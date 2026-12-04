# Releasing

Releases are published only by a maintainer, only after the tests pass and the staging
checklist is complete, and only with explicit approval. Sites running the plugin receive a
release automatically through Dashboard → Updates, so **a release is a deployment**.

## How updates reach sites

The plugin uses Plugin Update Checker 5.7 to read the **public** GitHub repository
`nirvanfreelancing-design/advercio-news-blocks`. It offers an update when the latest GitHub
Release has a higher version and an asset named exactly `advercio-news-blocks.zip`. Releases
without that asset are ignored (the auto-generated "Source code" archive is never installed).
No token is used or needed. If the repository is made private, updates stop working; do not
add a token to the plugin to fix this.

The repository can be changed with the `advercio_news_blocks_update_repository` filter, and
updates can be turned off in News Blocks → Settings → Advanced.

## One-time setup

1. The repository needs a `main` branch. **It currently has none** (the 1.0.0 work is on a
   development branch); merge the reviewed work into `main` first.
2. Recommended: GitHub → Settings → Environments → create `release` with *Required reviewers*,
   so publishing waits for a person to approve. Protect `main` and require the *Tests* workflow.

## Steps for a release

1. Update the version in all five places, and the date in the changelog:
   - `advercio-news-blocks.php` header `Version:` and `ADVERCIO_NEWS_BLOCKS_VERSION`
   - `readme.txt` `Stable tag:` (and the changelog/upgrade notice there)
   - `package.json` `version`
   - `CHANGELOG.md`: a `## [x.y.z] - YYYY-MM-DD` section at the top
2. Check: `bin/check-version.sh x.y.z`
3. Merge to `main`; wait for the *Tests* workflow to pass.
4. Install the CI ZIP artifact (or `bin/build-zip.sh` output) on staging and complete
   [STAGING-CHECKLIST.md](STAGING-CHECKLIST.md).
5. With approval, tag the commit on `main` and push the tag:
   ```bash
   git tag -a vx.y.z -m "Advercio News Blocks x.y.z"
   ```
   ```bash
   git push origin vx.y.z
   ```
6. The *Release* workflow verifies the tag is on `main` and versions match, runs the full test
   workflow, waits for approval in the `release` environment (if configured), builds the ZIP and
   publishes the GitHub Release with the ZIP, its SHA-256 file and notes from the changelog.
7. Confirm on a staging site with the previous version that the update appears and installs.

Only tags of the form `vX.Y.Z` publish. Pre-release tags such as `v1.1.0-beta.1` do not.

## If something goes wrong

- A failed workflow publishes nothing; fix, delete the tag, and tag again.
- A published release with a problem: publish a fixed higher version as soon as possible.
  Marking a release as a draft or deleting it stops further sites from updating, but sites that
  already updated keep it.
