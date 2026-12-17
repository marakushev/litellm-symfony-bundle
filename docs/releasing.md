# Releasing 0.1.0

The [v0.1.0 release](https://github.com/marakushev/litellm-php/releases/tag/v0.1.0) distributes the two packages as separate archives. The steps below describe how to prepare a release and publish the packages to Packagist.

1. Confirm ownership and availability of `litellm-php/client` and `litellm-php/symfony-bundle`, or replace the provisional vendor in all Composer files, path version overrides and installation examples. PHP namespaces can remain unchanged.
2. Choose package mirror repositories for Packagist. Add actual homepage, support and source URLs to package manifests and README links after those destinations exist.
3. Run `composer check` and the real-Proxy suite. Review the CI matrix on GitHub, and check documentation, licenses and changelog.
4. Commit reviewed files, including the root lockfile, when the owner authorizes it. Set the changelog release date, create the release tag `v0.1.0`, and push only when authorized.
5. The release-artifacts workflow prepares separate client and bundle archives with source, manifest, README, LICENSE and full docs. Attach the two reviewed archives to a GitHub release for the tag.
6. To publish on Packagist, split `packages/client` and `packages/bundle` into package repositories (for example with `git subtree split --prefix=packages/client` and `git subtree split --prefix=packages/bundle`), copy the shared `docs/` into each release tree if publishing the full docs there, push the reviewed split branches and tag each mirror `v0.1.0`. Keep the package READMEs/licenses in the split roots. Source manifests derive versions from tags and must not gain a hardcoded version field.
7. Register each mirror in Packagist under its manifest name and configure GitHub webhooks. Verify that a clean project can require `litellm-php/client:^0.1` and `litellm-php/symfony-bundle:^0.1`, without path repositories or development stability flags.

Manual publication is intentional for the first release while repository ownership and final package names remain undecided.

For reviewable local release directories:

```sh
php tools/build-release.php 0.1.0
```

This creates `dist/client` and `dist/bundle`, adds archive-only version metadata, and does not touch Git. It refuses to overwrite an existing build directory. The generated `dist/` is ignored by Git.
