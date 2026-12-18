/**
 * Components and app styles use design tokens only (G40, S02-F02, S02-R01).
 * Generated token files and the internal Storybook cockpit are excluded.
 */
const lengthProperties =
  /^(margin|padding|gap|row-gap|column-gap|inset|top|right|bottom|left|width|height|min-|max-|font-size|line-height|border-radius|outline-offset|letter-spacing)/;

export default {
  extends: ['stylelint-config-standard'],
  ignoreFiles: [
    'src/styles/tokens/**',
    'src/storybook/**',
    'storybook-static/**',
    'coverage/**',
    'dist/**',
  ],
  rules: {
    'color-no-hex': true,
    'color-named': 'never',
    'function-disallowed-list': [
      'rgb',
      'rgba',
      'hsl',
      'hsla',
      'hwb',
      'lab',
      'lch',
      'oklab',
      'oklch',
      'color',
    ],
    'declaration-property-unit-disallowed-list': {
      [`/${lengthProperties.source}/`]: ['px', 'rem', 'em', 'ch', 'vw', 'vh'],
      '/^(transition|animation)/': ['ms', 's'],
    },
    'declaration-property-value-allowed-list': {
      'z-index': ['/^var\\(--z-/', 'auto', '0'],
      'box-shadow': ['/^var\\(--shadow-/', 'none'],
    },
    'at-rule-no-unknown': [
      true,
      {
        ignoreAtRules: [
          'theme',
          'utility',
          'variant',
          'custom-variant',
          'apply',
          'reference',
          'source',
          'plugin',
          'config',
        ],
      },
    ],
    'import-notation': 'string',
    'selector-class-pattern': null,
    'custom-property-pattern': null,
    'no-descending-specificity': null,
    'declaration-no-important': null,
  },
};
