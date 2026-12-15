# Vue 3 app of mod_booking

Source of the booking dashboard. The app is bundled with webpack into a single AMD module,
`../amd/src/app-lazy.js`, which Moodle loads as `mod_booking/app-lazy`.

## Commands

    npm ci               # install the locked dependencies
    npm run build        # production bundle -> ../amd/src/app-lazy.js (not minified)
    npm run dev          # development bundle
    npm run watch        # development bundle, rebuilt on change
    npm run test:unit    # unit tests (Vitest, jsdom)

## After a build

1. Put `/* eslint-disable */` in the first line of `../amd/src/app-lazy.js`.
2. Run Moodle's `grunt amd` for mod_booking. It minifies `amd/src` into `amd/build`
   (`app-lazy.min.js` and its source map).
3. Commit `amd/src/app-lazy.js`, `amd/build/app-lazy.min.js` and `amd/build/app-lazy.min.js.map`
   together with the source change.

## Updating dependencies

    npm outdated
    npm audit

Keep `package.json` free of packages that no component imports; everything listed under
`dependencies` ends up in the bundle that is shipped with the plugin.
