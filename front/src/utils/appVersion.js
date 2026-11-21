import pkg from '../../package.json'

/** Version semver complète (ex. 2.0.0), utilisée par l'updater et les builds. */
export const appVersion = pkg.version

/** Version affichée dans l'UI : identique à package.json (ex. "v2.0.0"). */
export const appVersionLabel = `v${pkg.version}`
