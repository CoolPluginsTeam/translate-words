/******/ (() => { // webpackBootstrap
/******/ 	"use strict";
function _typeof(o) { "@babel/helpers - typeof"; return _typeof = "function" == typeof Symbol && "symbol" == typeof Symbol.iterator ? function (o) { return typeof o; } : function (o) { return o && "function" == typeof Symbol && o.constructor === Symbol && o !== Symbol.prototype ? "symbol" : typeof o; }, _typeof(o); }
function ownKeys(e, r) { var t = Object.keys(e); if (Object.getOwnPropertySymbols) { var o = Object.getOwnPropertySymbols(e); r && (o = o.filter(function (r) { return Object.getOwnPropertyDescriptor(e, r).enumerable; })), t.push.apply(t, o); } return t; }
function _objectSpread(e) { for (var r = 1; r < arguments.length; r++) { var t = null != arguments[r] ? arguments[r] : {}; r % 2 ? ownKeys(Object(t), !0).forEach(function (r) { _defineProperty(e, r, t[r]); }) : Object.getOwnPropertyDescriptors ? Object.defineProperties(e, Object.getOwnPropertyDescriptors(t)) : ownKeys(Object(t)).forEach(function (r) { Object.defineProperty(e, r, Object.getOwnPropertyDescriptor(t, r)); }); } return e; }
function _defineProperty(e, r, t) { return (r = _toPropertyKey(r)) in e ? Object.defineProperty(e, r, { value: t, enumerable: !0, configurable: !0, writable: !0 }) : e[r] = t, e; }
function _toPropertyKey(t) { var i = _toPrimitive(t, "string"); return "symbol" == _typeof(i) ? i : i + ""; }
function _toPrimitive(t, r) { if ("object" != _typeof(t) || !t) return t; var e = t[Symbol.toPrimitive]; if (void 0 !== e) { var i = e.call(t, r || "default"); if ("object" != _typeof(i)) return i; throw new TypeError("@@toPrimitive must return a primitive value."); } return ("string" === r ? String : Number)(t); }
/* global wp */
(function () {
  var _wp$i18n = wp.i18n,
    __ = _wp$i18n.__,
    _x = _wp$i18n._x;
  var _wp$blocks = wp.blocks,
    registerBlockType = _wp$blocks.registerBlockType,
    createBlock = _wp$blocks.createBlock;
  var Fragment = wp.element.Fragment;
  var _ref = wp.blockEditor || wp.editor,
    InspectorControls = _ref.InspectorControls,
    BlockControls = _ref.BlockControls,
    useBlockProps = _ref.useBlockProps; // fallback for older WP
  var _wp$components = wp.components,
    PanelBody = _wp$components.PanelBody,
    ToggleControl = _wp$components.ToggleControl,
    SelectControl = _wp$components.SelectControl,
    RadioControl = _wp$components.RadioControl,
    RangeControl = _wp$components.RangeControl,
    ToolbarGroup = _wp$components.ToolbarGroup,
    ToolbarButton = _wp$components.ToolbarButton,
    ToolbarDropdownMenu = _wp$components.ToolbarDropdownMenu,
    Disabled = _wp$components.Disabled;
  var UnitControl = wp.components.UnitControl || wp.components.__experimentalUnitControl;
  var el = wp.element.createElement;
  var ServerSideRender = wp.serverSideRender && wp.serverSideRender.default || wp.serverSideRender;
  var addFilter = wp.hooks.addFilter;

  // ---------------------------------------------------------------------------
  // Icon: Linguator logo as inline SVG (same shape as the "linguator" font
  // glyph \e900, drawn as a vector so it stays crisp in the inserter).
  // ---------------------------------------------------------------------------
  var LINGUATOR_ICON_PATH = 'M755.849 531.872v-425.656c0-91.122-73.987-165.096-165.096-165.096h-425.656c-91.122 0-165.096 73.974-165.096 165.096v425.656c0 91.122 73.974 165.096 165.096 165.096h425.656c91.109 0 165.096-73.974 165.096-165.096zM306.094 615.485h-59.474v-59.488h-178.463v-59.474l294.748-0.041c-21.449-55.801-50.713-103.863-87.045-145.609l0.497 0.583c-21.857 25.062-41.512 53.102-58.036 83.108l-1.247 2.471h-66.615c23.154-48.941 51.21-91.073 84.436-128.512l-0.482 0.553c-44.197-39.625-97.076-70.575-155.343-89.607l-3.090-0.873 15.947-57.371c71.530 22.869 133.146 59.015 184.846 105.899l-0.417-0.372c26.184-23.680 55.381-44.952 86.690-62.966l2.452-1.301 22.310 55.856c-26.231 15.653-48.948 32.421-69.884 51.141l0.429-0.377c46.513 52.546 83.235 114.981 106.547 183.611l1.123 3.809h58.532v59.474h-178.463zM558.913 377.549h-59.488l-130.840-327.175h64.075l35.663 89.225h121.638l35.731-89.225h64.089zM529.176 291.738l37.028-92.652h-74.124zM645.461 752.620c-0.026 1.081-0.040 2.355-0.040 3.632s0.015 2.551 0.044 3.820l-0.003-0.189c83.927 15.879 150.159 82.097 166.025 166.025 1.083 0.026 2.359 0.040 3.639 0.040s2.556-0.015 3.828-0.044l-0.189 0.003c15.865-83.927 82.097-150.146 166.025-166.025 0.026-1.081 0.040-2.355 0.040-3.632s-0.015-2.551-0.044-3.820l0.003 0.189c-83.927-15.879-150.159-82.097-166.025-166.038-1.083-0.026-2.359-0.040-3.639-0.040s-2.556 0.015-3.828 0.044l0.189-0.003c-15.865 83.941-82.097 150.159-166.025 166.038zM883.234 890.723l-0.014 1.447 0.014 1.461c33.655 6.607 59.755 32.702 66.282 65.825l0.087 0.530 1.447 0.014 1.447-0.014c6.614-33.653 32.714-59.749 65.839-66.268l0.530-0.087 0.014-1.461-0.014-1.447c-33.655-6.607-59.755-32.702-66.282-65.825l-0.087-0.530c-0.431-0.012-0.938-0.019-1.447-0.019s-1.016 0.007-1.522 0.021l0.074-0.002c-6.614 33.653-32.714 59.749-65.839 66.268l-0.530 0.087zM509.788 822.620l-0.014 1.461 0.014 1.447c33.649 6.612 59.744 32.706 66.268 65.825l0.087 0.530 1.447 0.014 1.461-0.014c6.612-33.649 32.706-59.744 65.825-66.268l0.530-0.087 0.014-1.447-0.014-1.461c-33.649-6.612-59.744-32.706-66.268-65.825l-0.087-0.530-1.461-0.014-1.447 0.014c-6.612 33.649-32.706 59.744-65.825 66.268l-0.530 0.087z';
  var TranslationIcon = el('svg', {
    width: 24,
    height: 24,
    viewBox: '0 0 1024 1024',
    xmlns: 'http://www.w3.org/2000/svg',
    'aria-hidden': true,
    focusable: false
  },
  // Font glyphs are y-up with ascent 960: flip them into SVG space.
  el('path', {
    d: LINGUATOR_ICON_PATH,
    fill: 'currentColor',
    transform: 'matrix(1 0 0 -1 0 960)'
  }));

  // ---------------------------------------------------------------------------
  // Icon: submenu chevron (used in nav dropdown)
  // ---------------------------------------------------------------------------
  var SubmenuChevron = function SubmenuChevron() {
    return wp.element.createElement('svg', {
      width: 12,
      height: 12,
      viewBox: '0 0 12 12',
      xmlns: 'http://www.w3.org/2000/svg',
      fill: 'none'
    }, wp.element.createElement('path', {
      d: 'M1.5 4L6 8l4.5-4',
      strokeWidth: 1.5,
      stroke: 'currentColor'
    }));
  };

  // ---------------------------------------------------------------------------
  // Regular block: linguator/language-switcher
  // ---------------------------------------------------------------------------
  var CSS_LENGTH_UNITS = [{
    value: 'px',
    label: 'px'
  }, {
    value: 'em',
    label: 'em'
  }, {
    value: 'rem',
    label: 'rem'
  }, {
    value: 'vh',
    label: 'vh'
  }, {
    value: 'vw',
    label: 'vw'
  }];
  var LABEL_SPACING_DEFAULT_VALUE = '0.3em';
  var switcherAttributes = {
    layout: {
      type: 'string',
      enum: ['vertical', 'horizontal', 'dropdown', 'select'],
      default: 'vertical'
    },
    show_labels: {
      type: 'string',
      enum: ['names', 'codes', ''],
      default: 'names'
    },
    show_flags: {
      type: 'boolean',
      default: false
    },
    force_home: {
      type: 'boolean',
      default: false
    },
    hide_current: {
      type: 'boolean',
      default: false
    },
    hide_if_no_translation: {
      type: 'boolean',
      default: false
    },
    flag_aspect_ratio: {
      type: 'string',
      enum: ['3:2', '1:1'],
      default: '3:2'
    },
    flag_border_radius: {
      type: 'number',
      default: 0
    },
    flag_width: {
      type: 'string',
      default: '18px'
    },
    flag_label_spacing: {
      type: 'string',
      default: LABEL_SPACING_DEFAULT_VALUE
    },
    className: {
      type: 'string',
      default: ''
    }
  };
  var switcherDefaults = Object.keys(switcherAttributes).reduce(function (defaults, key) {
    defaults[key] = switcherAttributes[key].default;
    return defaults;
  }, {});

  // Converts blocks saved with the `dropdown` and `show_names` attributes.
  var getDeprecated = function getDeprecated(defaults, dropdownLayout) {
    return [{
      attributes: {
        dropdown: {
          type: 'boolean',
          default: false
        },
        show_names: {
          type: 'boolean',
          default: true
        },
        show_flags: {
          type: 'boolean',
          default: false
        },
        force_home: {
          type: 'boolean',
          default: false
        },
        hide_current: {
          type: 'boolean',
          default: false
        },
        hide_if_no_translation: {
          type: 'boolean',
          default: false
        },
        className: {
          type: 'string',
          default: ''
        }
      },
      isEligible: function isEligible(attributes) {
        return 'dropdown' in attributes || 'show_names' in attributes;
      },
      migrate: function migrate(attributes) {
        return migrateLegacyAttributes(attributes, defaults, dropdownLayout);
      },
      save: function save() {
        return null;
      }
    }];
  };

  // Maps the `dropdown` and `show_names` attributes to the current ones.
  function migrateLegacyAttributes(attributes, defaults, dropdownLayout) {
    var dropdown = attributes.dropdown,
      show_names = attributes.show_names,
      show_flags = attributes.show_flags,
      force_home = attributes.force_home,
      hide_current = attributes.hide_current,
      hide_if_no_translation = attributes.hide_if_no_translation,
      className = attributes.className;
    return _objectSpread(_objectSpread({}, defaults), {}, {
      layout: dropdown ? dropdownLayout : defaults.layout,
      show_labels: show_names ? 'names' : '',
      show_flags: show_names ? !!show_flags : true,
      force_home: !!force_home,
      hide_current: !!hide_current,
      hide_if_no_translation: !!hide_if_no_translation,
      className: className || ''
    });
  }
  var deprecated = getDeprecated(switcherDefaults, 'select');

  // Toolbar and inspector controls of the language switcher block.
  function SwitcherControls(_ref2) {
    var attributes = _ref2.attributes,
      setAttributes = _ref2.setAttributes,
      _ref2$allowedLayouts = _ref2.allowedLayouts,
      allowedLayouts = _ref2$allowedLayouts === void 0 ? null : _ref2$allowedLayouts;
    var layout = attributes.layout,
      show_labels = attributes.show_labels,
      show_flags = attributes.show_flags,
      force_home = attributes.force_home,
      hide_current = attributes.hide_current,
      flag_aspect_ratio = attributes.flag_aspect_ratio,
      flag_border_radius = attributes.flag_border_radius,
      flag_width = attributes.flag_width,
      flag_label_spacing = attributes.flag_label_spacing,
      hide_if_no_translation = attributes.hide_if_no_translation;
    var warn = function warn(message) {
      if (wp.data && wp.notices) {
        wp.data.dispatch(wp.notices.store || 'core/notices').createWarningNotice(message);
      }
    };
    var noLabelsWarning = __('Labels cannot be hidden if flags are not shown.', 'translate-words');
    var noFlagsWarning = __('Flags cannot be hidden if labels are not displayed.', 'translate-words');
    var layoutOptions = [{
      label: _x('Horizontal', 'layout', 'translate-words'),
      value: 'horizontal'
    }, {
      label: _x('Vertical', 'layout', 'translate-words'),
      value: 'vertical'
    }, {
      label: __('Dropdown', 'translate-words'),
      value: 'dropdown'
    }, {
      label: __('Selector', 'translate-words'),
      value: 'select'
    }].filter(function (option) {
      return !allowedLayouts || allowedLayouts.includes(option.value);
    });
    var layoutToolbarControls = layoutOptions.filter(function (option) {
      return 'select' !== option.value;
    }).map(function (option) {
      return {
        title: option.label,
        onClick: function onClick() {
          return setAttributes({
            layout: option.value
          });
        }
      };
    });
    var labelOptions = [{
      label: __('Language names', 'translate-words'),
      value: 'names'
    }, {
      label: __('Language codes', 'translate-words'),
      value: 'codes'
    }];
    var toolbarLabelControls = [{
      title: __('Language names', 'translate-words'),
      onClick: function onClick() {
        return setAttributes({
          show_labels: 'names'
        });
      }
    }, {
      title: __('Language codes', 'translate-words'),
      onClick: function onClick() {
        return setAttributes({
          show_labels: 'codes'
        });
      }
    }];
    if (show_flags) {
      labelOptions.push({
        label: _x('None', 'Labels', 'translate-words'),
        value: ''
      });
      toolbarLabelControls.push({
        title: _x('None', 'Labels', 'translate-words'),
        onClick: function onClick() {
          return setAttributes({
            show_labels: '',
            flag_label_spacing: LABEL_SPACING_DEFAULT_VALUE
          });
        }
      });
    }
    var onLayoutChange = function onLayoutChange(value) {
      var patch = {
        layout: value
      };
      if ('select' === value) {
        patch.show_flags = false;
        if ('' === show_labels) {
          patch.show_labels = 'names';
        }
      }
      setAttributes(patch);
    };
    var onLabelsChange = function onLabelsChange(value) {
      if ('' === value) {
        if (!show_flags) {
          warn(noLabelsWarning);
          return;
        }
        setAttributes({
          show_labels: value,
          flag_label_spacing: LABEL_SPACING_DEFAULT_VALUE
        });
        return;
      }
      setAttributes({
        show_labels: value
      });
    };
    var onFlagsChange = function onFlagsChange(value) {
      if ('' === show_labels && !value) {
        warn(noFlagsWarning);
        return;
      }
      setAttributes({
        show_flags: !!value
      });
    };
    var flagControls = show_flags && [el(RadioControl, {
      key: 'aspect',
      label: __('Aspect', 'translate-words'),
      selected: flag_aspect_ratio,
      options: [{
        label: __('Landscape (3:2)', 'translate-words'),
        value: '3:2'
      }, {
        label: __('Square (1:1)', 'translate-words'),
        value: '1:1'
      }],
      onChange: function onChange(value) {
        return setAttributes({
          flag_aspect_ratio: value
        });
      }
    }), el(RangeControl, {
      key: 'radius',
      label: __('Border radius', 'translate-words'),
      initialPosition: 0,
      value: flag_border_radius,
      min: 0,
      max: 100,
      step: 1,
      allowReset: true,
      resetFallbackValue: 0,
      onChange: function onChange(value) {
        return setAttributes({
          flag_border_radius: value || 0
        });
      },
      __next40pxDefaultSize: true
    }), UnitControl && el(UnitControl, {
      key: 'width',
      __next40pxDefaultSize: true,
      label: __('Size', 'translate-words'),
      value: flag_width,
      units: CSS_LENGTH_UNITS,
      onChange: function onChange(value) {
        return setAttributes({
          flag_width: value
        });
      }
    }), UnitControl && '' !== show_labels && el(UnitControl, {
      key: 'spacing',
      __next40pxDefaultSize: true,
      label: __('Label spacing', 'translate-words'),
      value: flag_label_spacing,
      units: CSS_LENGTH_UNITS,
      onChange: function onChange(value) {
        return setAttributes({
          flag_label_spacing: value
        });
      }
    })];
    return el(Fragment, {}, el(InspectorControls, {}, el(PanelBody, {
      title: __('Display', 'translate-words')
    }, el(SelectControl, {
      label: __('Layout', 'translate-words'),
      value: layout,
      options: layoutOptions,
      onChange: onLayoutChange,
      __next40pxDefaultSize: true
    }), 'select' !== layout && el(SelectControl, {
      label: __('Labels', 'translate-words'),
      value: show_labels,
      options: labelOptions,
      onChange: onLabelsChange,
      __next40pxDefaultSize: true
    })), 'select' !== layout && el(PanelBody, {
      title: __('Flags Settings', 'translate-words')
    }, el(ToggleControl, {
      label: __('Display flags', 'translate-words'),
      checked: !!show_flags,
      onChange: onFlagsChange
    }), flagControls), el(PanelBody, {
      title: __('Behavior', 'translate-words')
    }, el(ToggleControl, {
      label: __('Force link to front page', 'translate-words'),
      checked: !!force_home,
      onChange: function onChange(value) {
        return setAttributes({
          force_home: !!value
        });
      }
    }), el(ToggleControl, {
      label: __('Hide the current language', 'translate-words'),
      checked: !!hide_current,
      onChange: function onChange(value) {
        return setAttributes({
          hide_current: !!value
        });
      }
    }), el(ToggleControl, {
      label: __('Hide languages with no translation', 'translate-words'),
      checked: !!hide_if_no_translation,
      onChange: function onChange(value) {
        return setAttributes({
          hide_if_no_translation: !!value
        });
      }
    }))), el(BlockControls, {}, el(ToolbarGroup, {}, el(ToolbarDropdownMenu, {
      icon: 'layout',
      label: __('Layout', 'translate-words'),
      controls: layoutToolbarControls
    }), 'select' !== layout && el(ToolbarButton, {
      icon: el('span', {
        className: 'dashicons dashicons-flag'
      }),
      label: show_flags ? __('Hide flags', 'translate-words') : __('Display flags', 'translate-words'),
      onClick: function onClick() {
        return onFlagsChange(!show_flags);
      }
    }), 'select' !== layout && el(ToolbarDropdownMenu, {
      icon: el('span', {
        className: 'dashicons dashicons-editor-textcolor'
      }),
      label: __('Labels', 'translate-words'),
      controls: toolbarLabelControls
    }))));
  }
  registerBlockType('linguator/language-switcher', {
    apiVersion: 3,
    title: __('Language switcher', 'translate-words'),
    description: __('Add a language switcher so visitors can select their preferred language.', 'translate-words'),
    icon: TranslationIcon,
    category: 'widgets',
    attributes: switcherAttributes,
    supports: {
      html: false,
      spacing: {
        margin: true,
        padding: true,
        blockGap: true
      },
      align: true,
      color: {
        background: true
      },
      typography: {
        fontSize: true,
        lineHeight: true,
        textAlign: true
      }
    },
    deprecated: deprecated,
    edit: function edit(props) {
      var blockProps = useBlockProps ? useBlockProps() : {};
      return el('div', blockProps, el(SwitcherControls, {
        attributes: props.attributes,
        setAttributes: props.setAttributes
      }), el(Disabled, {}, ServerSideRender ? el(ServerSideRender, {
        block: 'linguator/language-switcher',
        attributes: props.attributes,
        skipBlockSupportAttributes: true
      }) : el('div', {}, __('Language Switcher preview (SSR not available).', 'translate-words'))));
    },
    save: function save() {
      return null;
    } // Rendered via PHP
  });

  // ---------------------------------------------------------------------------
  // Navigation child block: linguator/navigation-language-switcher
  // ---------------------------------------------------------------------------
  var NAV_BLOCK = 'linguator/navigation-language-switcher';
  var navAttributes = _objectSpread(_objectSpread({}, switcherAttributes), {}, {
    layout: {
      type: 'string',
      enum: ['horizontal', 'dropdown'],
      default: 'horizontal'
    }
  });
  var navDefaults = _objectSpread(_objectSpread({}, switcherDefaults), {}, {
    layout: 'horizontal'
  });
  var navDeprecated = getDeprecated(navDefaults, 'dropdown');
  registerBlockType(NAV_BLOCK, {
    apiVersion: 3,
    title: __('Language switcher', 'translate-words'),
    description: __('Add a language switcher to the Navigation block.', 'translate-words'),
    icon: TranslationIcon,
    category: 'widgets',
    parent: ['core/navigation'],
    attributes: navAttributes,
    deprecated: navDeprecated,
    usesContext: ['textColor', 'customTextColor', 'backgroundColor', 'customBackgroundColor', 'overlayTextColor', 'customOverlayTextColor', 'overlayBackgroundColor', 'customOverlayBackgroundColor', 'fontSize', 'customFontSize', 'showSubmenuIcon', 'openSubmenusOnClick', 'style'],
    transforms: {
      from: [{
        type: 'block',
        blocks: ['core/navigation-link'],
        transform: function transform() {
          return createBlock(NAV_BLOCK);
        }
      }]
    },
    edit: function edit(props) {
      var attributes = props.attributes,
        setAttributes = props.setAttributes,
        context = props.context;
      var _ref3 = context || {},
        showSubmenuIcon = _ref3.showSubmenuIcon,
        openSubmenusOnClick = _ref3.openSubmenusOnClick;
      var layout = attributes.layout,
        show_flags = attributes.show_flags,
        flag_aspect_ratio = attributes.flag_aspect_ratio;
      var aspectRatioClass = show_flags && flag_aspect_ratio ? "lmat-aspect-ratio-".concat(flag_aspect_ratio.replace(':', '')) : '';
      var blockProps = useBlockProps ? useBlockProps({
        className: aspectRatioClass || undefined
      }) : {};
      var maybeSubmenuIcon = 'dropdown' === layout && (showSubmenuIcon || openSubmenusOnClick) ? el('span', {
        className: 'wp-block-navigation__submenu-icon'
      }, el(SubmenuChevron)) : null;
      return el('div', blockProps, el(SwitcherControls, {
        attributes: attributes,
        setAttributes: setAttributes,
        allowedLayouts: ['horizontal', 'dropdown']
      }), el(Disabled, {}, el('div', {
        className: 'wp-block-navigation-item'
      }, ServerSideRender ? el(ServerSideRender, {
        block: NAV_BLOCK,
        attributes: attributes,
        className: 'wp-block-navigation__container block-editor-block-list__layout'
      }) : el('div', {}, __('Language Switcher (Navigation) preview (SSR not available).', 'translate-words')), maybeSubmenuIcon)));
    },
    save: function save() {
      return null;
    } // Rendered via PHP
  });

  // ---------------------------------------------------------------------------
  // Classic Menu → Navigation conversion hook
  // Replaces a menu item with URL "#lmat_switcher" by our NAV_BLOCK with options from meta._lmat_menu_item
  // WARNING: relies on an unstable filter that may change across WP versions.
  // ---------------------------------------------------------------------------
  function mapBlockTree(blocks, menuItems, blocksMapping, mapper) {
    var _convert = function convert(block) {
      var replaced = mapper(block, menuItems, blocksMapping);
      var innerBlocks = (replaced.innerBlocks || []).map(function (b) {
        return _convert(b);
      });
      return _objectSpread(_objectSpread({}, replaced), {}, {
        innerBlocks: innerBlocks
      });
    };
    return blocks.map(_convert);
  }
  function blocksFilter(block, menuItems, blocksMapping) {
    if (block.name === 'core/navigation-link' && block.attributes && block.attributes.url === '#lmat_switcher') {
      var menuItem = (menuItems || []).find(function (m) {
        return m && m.url === '#lmat_switcher';
      });
      var meta = menuItem && menuItem.meta && menuItem.meta._lmat_menu_item || {};
      var attrs = 'layout' in meta || !('dropdown' in meta || 'show_names' in meta) ? meta : migrateLegacyAttributes(meta, navDefaults, 'dropdown');
      var newBlock = createBlock(NAV_BLOCK, attrs);
      if (menuItem && typeof menuItem.id !== 'undefined') {
        blocksMapping[menuItem.id] = newBlock.clientId;
      }
      return newBlock;
    }
    return block;
  }
  function menuItemsToBlocksFilter(blocks, menuItems) {
    return _objectSpread(_objectSpread({}, blocks), {}, {
      innerBlocks: mapBlockTree(blocks.innerBlocks || [], menuItems || [], blocks.mapping || {}, blocksFilter)
    });
  }
  addFilter('blocks.navigation.__unstableMenuItemsToBlocks', 'linguator/include-language-switcher', menuItemsToBlocksFilter);
})();
/******/ })()
;