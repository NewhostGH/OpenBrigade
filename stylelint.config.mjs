// CSS lint (UI migration plan §3). Rules apply to the Transition design files.
// Every file is linted: the old look is gone (UI migration plan phase 6).

export default {
    extends: ['stylelint-config-standard'],
    rules: {
        // Colours only as tokens: hex values live in variables.css.
        'color-no-hex': true,
        'color-named': 'never',
        'selector-max-specificity': '0,3,0',
        'declaration-no-important': true,
        'selector-class-pattern': null,
        'custom-property-pattern': null,
        'no-descending-specificity': null,
        'import-notation': 'string',
        'custom-property-empty-line-before': null,
    },
    overrides: [
        { files: ['resources/css/variables.css'], rules: { 'color-no-hex': null, 'color-named': null } },
        { files: ['resources/css/ob-utilities.css'], rules: { 'declaration-no-important': null } },
    ],
};
