/* global wp */
(function () {
    const { __, _x } = wp.i18n;
    const { registerBlockType, createBlock } = wp.blocks;
    const { Fragment } = wp.element;
    const {
      InspectorControls,
      BlockControls,
      useBlockProps,
    } = wp.blockEditor || wp.editor; // fallback for older WP
    const {
      PanelBody,
      ToggleControl,
      SelectControl,
      RadioControl,
      RangeControl,
      ToolbarGroup,
      ToolbarButton,
      ToolbarDropdownMenu,
      Disabled,
    } = wp.components;
    const UnitControl = wp.components.UnitControl || wp.components.__experimentalUnitControl;
    const el = wp.element.createElement;
    const ServerSideRender = (wp.serverSideRender && wp.serverSideRender.default) || wp.serverSideRender;
    const { addFilter } = wp.hooks;

    // ---------------------------------------------------------------------------
    // Icon: Linguator logo as inline SVG (same shape as the "linguator" font
    // glyph \e900, drawn as a vector so it stays crisp in the inserter).
    // ---------------------------------------------------------------------------
    const LINGUATOR_ICON_PATH = 'M755.849 531.872v-425.656c0-91.122-73.987-165.096-165.096-165.096h-425.656c-91.122 0-165.096 73.974-165.096 165.096v425.656c0 91.122 73.974 165.096 165.096 165.096h425.656c91.109 0 165.096-73.974 165.096-165.096zM306.094 615.485h-59.474v-59.488h-178.463v-59.474l294.748-0.041c-21.449-55.801-50.713-103.863-87.045-145.609l0.497 0.583c-21.857 25.062-41.512 53.102-58.036 83.108l-1.247 2.471h-66.615c23.154-48.941 51.21-91.073 84.436-128.512l-0.482 0.553c-44.197-39.625-97.076-70.575-155.343-89.607l-3.090-0.873 15.947-57.371c71.530 22.869 133.146 59.015 184.846 105.899l-0.417-0.372c26.184-23.680 55.381-44.952 86.690-62.966l2.452-1.301 22.310 55.856c-26.231 15.653-48.948 32.421-69.884 51.141l0.429-0.377c46.513 52.546 83.235 114.981 106.547 183.611l1.123 3.809h58.532v59.474h-178.463zM558.913 377.549h-59.488l-130.840-327.175h64.075l35.663 89.225h121.638l35.731-89.225h64.089zM529.176 291.738l37.028-92.652h-74.124zM645.461 752.620c-0.026 1.081-0.040 2.355-0.040 3.632s0.015 2.551 0.044 3.820l-0.003-0.189c83.927 15.879 150.159 82.097 166.025 166.025 1.083 0.026 2.359 0.040 3.639 0.040s2.556-0.015 3.828-0.044l-0.189 0.003c15.865-83.927 82.097-150.146 166.025-166.025 0.026-1.081 0.040-2.355 0.040-3.632s-0.015-2.551-0.044-3.820l0.003 0.189c-83.927-15.879-150.159-82.097-166.025-166.038-1.083-0.026-2.359-0.040-3.639-0.040s-2.556 0.015-3.828 0.044l0.189-0.003c-15.865 83.941-82.097 150.159-166.025 166.038zM883.234 890.723l-0.014 1.447 0.014 1.461c33.655 6.607 59.755 32.702 66.282 65.825l0.087 0.530 1.447 0.014 1.447-0.014c6.614-33.653 32.714-59.749 65.839-66.268l0.530-0.087 0.014-1.461-0.014-1.447c-33.655-6.607-59.755-32.702-66.282-65.825l-0.087-0.530c-0.431-0.012-0.938-0.019-1.447-0.019s-1.016 0.007-1.522 0.021l0.074-0.002c-6.614 33.653-32.714 59.749-65.839 66.268l-0.530 0.087zM509.788 822.620l-0.014 1.461 0.014 1.447c33.649 6.612 59.744 32.706 66.268 65.825l0.087 0.530 1.447 0.014 1.461-0.014c6.612-33.649 32.706-59.744 65.825-66.268l0.530-0.087 0.014-1.447-0.014-1.461c-33.649-6.612-59.744-32.706-66.268-65.825l-0.087-0.530-1.461-0.014-1.447 0.014c-6.612 33.649-32.706 59.744-65.825 66.268l-0.530 0.087z';

    const TranslationIcon = el(
      'svg',
      { width: 24, height: 24, viewBox: '0 0 1024 1024', xmlns: 'http://www.w3.org/2000/svg', 'aria-hidden': true, focusable: false },
      // Font glyphs are y-up with ascent 960: flip them into SVG space.
      el('path', { d: LINGUATOR_ICON_PATH, fill: 'currentColor', transform: 'matrix(1 0 0 -1 0 960)' })
    );
  
    // ---------------------------------------------------------------------------
    // Icon: submenu chevron (used in nav dropdown)
    // ---------------------------------------------------------------------------
    const SubmenuChevron = function () {
      return wp.element.createElement(
        'svg',
        { width: 12, height: 12, viewBox: '0 0 12 12', xmlns: 'http://www.w3.org/2000/svg', fill: 'none' },
        wp.element.createElement('path', { d: 'M1.5 4L6 8l4.5-4', strokeWidth: 1.5, stroke: 'currentColor' })
      );
    };
  
    // ---------------------------------------------------------------------------
    // Regular block: linguator/language-switcher
    // ---------------------------------------------------------------------------
    const CSS_LENGTH_UNITS = [
      { value: 'px', label: 'px' },
      { value: 'em', label: 'em' },
      { value: 'rem', label: 'rem' },
      { value: 'vh', label: 'vh' },
      { value: 'vw', label: 'vw' },
    ];
    const LABEL_SPACING_DEFAULT_VALUE = '0.3em';

    const switcherAttributes = {
      layout: { type: 'string', enum: ['vertical', 'horizontal', 'dropdown', 'select'], default: 'vertical' },
      show_labels: { type: 'string', enum: ['names', 'codes', ''], default: 'names' },
      show_flags: { type: 'boolean', default: false },
      force_home: { type: 'boolean', default: false },
      hide_current: { type: 'boolean', default: false },
      hide_if_no_translation: { type: 'boolean', default: false },
      flag_aspect_ratio: { type: 'string', enum: ['3:2', '1:1'], default: '3:2' },
      flag_border_radius: { type: 'number', default: 0 },
      flag_width: { type: 'string', default: '18px' },
      flag_label_spacing: { type: 'string', default: LABEL_SPACING_DEFAULT_VALUE },
      className: { type: 'string', default: '' },
    };

    const switcherDefaults = Object.keys(switcherAttributes).reduce((defaults, key) => {
      defaults[key] = switcherAttributes[key].default;
      return defaults;
    }, {});

    // Converts blocks saved with the `dropdown` and `show_names` attributes.
    const getDeprecated = (defaults, dropdownLayout) => [
      {
        attributes: {
          dropdown: { type: 'boolean', default: false },
          show_names: { type: 'boolean', default: true },
          show_flags: { type: 'boolean', default: false },
          force_home: { type: 'boolean', default: false },
          hide_current: { type: 'boolean', default: false },
          hide_if_no_translation: { type: 'boolean', default: false },
          className: { type: 'string', default: '' },
        },
        isEligible: (attributes) => 'dropdown' in attributes || 'show_names' in attributes,
        migrate: (attributes) => migrateLegacyAttributes(attributes, defaults, dropdownLayout),
        save: () => null,
      },
    ];

    // Maps the `dropdown` and `show_names` attributes to the current ones.
    function migrateLegacyAttributes(attributes, defaults, dropdownLayout) {
      const { dropdown, show_names, show_flags, force_home, hide_current, hide_if_no_translation, className } = attributes;
      return {
        ...defaults,
        layout: dropdown ? dropdownLayout : defaults.layout,
        show_labels: show_names ? 'names' : '',
        show_flags: show_names ? !!show_flags : true,
        force_home: !!force_home,
        hide_current: !!hide_current,
        hide_if_no_translation: !!hide_if_no_translation,
        className: className || '',
      };
    }

    const deprecated = getDeprecated(switcherDefaults, 'select');

    // Toolbar and inspector controls of the language switcher block.
    function SwitcherControls({ attributes, setAttributes, allowedLayouts = null }) {
      const {
        layout,
        show_labels,
        show_flags,
        force_home,
        hide_current,
        flag_aspect_ratio,
        flag_border_radius,
        flag_width,
        flag_label_spacing,
        hide_if_no_translation,
      } = attributes;

      const warn = (message) => {
        if (wp.data && wp.notices) {
          wp.data.dispatch(wp.notices.store || 'core/notices').createWarningNotice(message);
        }
      };
      const noLabelsWarning = __('Labels cannot be hidden if flags are not shown.', 'translate-words');
      const noFlagsWarning = __('Flags cannot be hidden if labels are not displayed.', 'translate-words');

      const layoutOptions = [
        { label: _x('Horizontal', 'layout', 'translate-words'), value: 'horizontal' },
        { label: _x('Vertical', 'layout', 'translate-words'), value: 'vertical' },
        { label: __('Dropdown', 'translate-words'), value: 'dropdown' },
        { label: __('Selector', 'translate-words'), value: 'select' },
      ].filter((option) => !allowedLayouts || allowedLayouts.includes(option.value));
      const layoutToolbarControls = layoutOptions
        .filter((option) => 'select' !== option.value)
        .map((option) => ({ title: option.label, onClick: () => setAttributes({ layout: option.value }) }));

      const labelOptions = [
        { label: __('Language names', 'translate-words'), value: 'names' },
        { label: __('Language codes', 'translate-words'), value: 'codes' },
      ];
      const toolbarLabelControls = [
        { title: __('Language names', 'translate-words'), onClick: () => setAttributes({ show_labels: 'names' }) },
        { title: __('Language codes', 'translate-words'), onClick: () => setAttributes({ show_labels: 'codes' }) },
      ];
      if (show_flags) {
        labelOptions.push({ label: _x('None', 'Labels', 'translate-words'), value: '' });
        toolbarLabelControls.push({
          title: _x('None', 'Labels', 'translate-words'),
          onClick: () => setAttributes({ show_labels: '', flag_label_spacing: LABEL_SPACING_DEFAULT_VALUE }),
        });
      }

      const onLayoutChange = (value) => {
        const patch = { layout: value };
        if ('select' === value) {
          patch.show_flags = false;
          if ('' === show_labels) {
            patch.show_labels = 'names';
          }
        }
        setAttributes(patch);
      };

      const onLabelsChange = (value) => {
        if ('' === value) {
          if (!show_flags) {
            warn(noLabelsWarning);
            return;
          }
          setAttributes({ show_labels: value, flag_label_spacing: LABEL_SPACING_DEFAULT_VALUE });
          return;
        }
        setAttributes({ show_labels: value });
      };

      const onFlagsChange = (value) => {
        if ('' === show_labels && !value) {
          warn(noFlagsWarning);
          return;
        }
        setAttributes({ show_flags: !!value });
      };

      const flagControls = show_flags && [
        el(RadioControl, {
          key: 'aspect',
          label: __('Aspect', 'translate-words'),
          selected: flag_aspect_ratio,
          options: [
            { label: __('Landscape (3:2)', 'translate-words'), value: '3:2' },
            { label: __('Square (1:1)', 'translate-words'), value: '1:1' },
          ],
          onChange: (value) => setAttributes({ flag_aspect_ratio: value }),
        }),
        el(RangeControl, {
          key: 'radius',
          label: __('Border radius', 'translate-words'),
          initialPosition: 0,
          value: flag_border_radius,
          min: 0,
          max: 100,
          step: 1,
          allowReset: true,
          resetFallbackValue: 0,
          onChange: (value) => setAttributes({ flag_border_radius: value || 0 }),
          __next40pxDefaultSize: true,
        }),
        UnitControl &&
          el(UnitControl, {
            key: 'width',
            __next40pxDefaultSize: true,
            label: __('Size', 'translate-words'),
            value: flag_width,
            units: CSS_LENGTH_UNITS,
            onChange: (value) => setAttributes({ flag_width: value }),
          }),
        UnitControl &&
          '' !== show_labels &&
          el(UnitControl, {
            key: 'spacing',
            __next40pxDefaultSize: true,
            label: __('Label spacing', 'translate-words'),
            value: flag_label_spacing,
            units: CSS_LENGTH_UNITS,
            onChange: (value) => setAttributes({ flag_label_spacing: value }),
          }),
      ];

      return el(
        Fragment,
        {},
        el(
          InspectorControls,
          {},
          el(
            PanelBody,
            { title: __('Display', 'translate-words') },
            el(SelectControl, {
              label: __('Layout', 'translate-words'),
              value: layout,
              options: layoutOptions,
              onChange: onLayoutChange,
              __next40pxDefaultSize: true,
            }),
            'select' !== layout &&
              el(SelectControl, {
                label: __('Labels', 'translate-words'),
                value: show_labels,
                options: labelOptions,
                onChange: onLabelsChange,
                __next40pxDefaultSize: true,
              })
          ),
          'select' !== layout &&
            el(
              PanelBody,
              { title: __('Flags Settings', 'translate-words') },
              el(ToggleControl, {
                label: __('Display flags', 'translate-words'),
                checked: !!show_flags,
                onChange: onFlagsChange,
              }),
              flagControls
            ),
          el(
            PanelBody,
            { title: __('Behavior', 'translate-words') },
            el(ToggleControl, {
              label: __('Force link to front page', 'translate-words'),
              checked: !!force_home,
              onChange: (value) => setAttributes({ force_home: !!value }),
            }),
            el(ToggleControl, {
              label: __('Hide the current language', 'translate-words'),
              checked: !!hide_current,
              onChange: (value) => setAttributes({ hide_current: !!value }),
            }),
            el(ToggleControl, {
              label: __('Hide languages with no translation', 'translate-words'),
              checked: !!hide_if_no_translation,
              onChange: (value) => setAttributes({ hide_if_no_translation: !!value }),
            })
          )
        ),
        el(
          BlockControls,
          {},
          el(
            ToolbarGroup,
            {},
            el(ToolbarDropdownMenu, {
              icon: 'layout',
              label: __('Layout', 'translate-words'),
              controls: layoutToolbarControls,
            }),
            'select' !== layout &&
              el(ToolbarButton, {
                icon: el('span', { className: 'dashicons dashicons-flag' }),
                label: show_flags ? __('Hide flags', 'translate-words') : __('Display flags', 'translate-words'),
                onClick: () => onFlagsChange(!show_flags),
              }),
            'select' !== layout &&
              el(ToolbarDropdownMenu, {
                icon: el('span', { className: 'dashicons dashicons-editor-textcolor' }),
                label: __('Labels', 'translate-words'),
                controls: toolbarLabelControls,
              })
          )
        )
      );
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
        spacing: { margin: true, padding: true, blockGap: true },
        align: true,
        color: { background: true },
        typography: { fontSize: true, lineHeight: true, textAlign: true },
      },
      deprecated,
      edit: (props) => {
        const blockProps = useBlockProps ? useBlockProps() : {};
        return el(
          'div',
          blockProps,
          el(SwitcherControls, { attributes: props.attributes, setAttributes: props.setAttributes }),
          el(
            Disabled,
            {},
            ServerSideRender
              ? el(ServerSideRender, {
                  block: 'linguator/language-switcher',
                  attributes: props.attributes,
                  skipBlockSupportAttributes: true,
                })
              : el('div', {}, __('Language Switcher preview (SSR not available).', 'translate-words'))
          )
        );
      },
      save: () => null, // Rendered via PHP
    });

    // ---------------------------------------------------------------------------
    // Navigation child block: linguator/navigation-language-switcher
    // ---------------------------------------------------------------------------
    const NAV_BLOCK = 'linguator/navigation-language-switcher';
    const navAttributes = {
      ...switcherAttributes,
      layout: { type: 'string', enum: ['horizontal', 'dropdown'], default: 'horizontal' },
    };
    const navDefaults = { ...switcherDefaults, layout: 'horizontal' };
    const navDeprecated = getDeprecated(navDefaults, 'dropdown');
    registerBlockType(NAV_BLOCK, {
      apiVersion: 3,
      title: __('Language switcher', 'translate-words'),
      description: __('Add a language switcher to the Navigation block.', 'translate-words'),
      icon: TranslationIcon,
      category: 'widgets',
      parent: ['core/navigation'],
      attributes: navAttributes,
      deprecated: navDeprecated,
      usesContext: [
        'textColor',
        'customTextColor',
        'backgroundColor',
        'customBackgroundColor',
        'overlayTextColor',
        'customOverlayTextColor',
        'overlayBackgroundColor',
        'customOverlayBackgroundColor',
        'fontSize',
        'customFontSize',
        'showSubmenuIcon',
        'openSubmenusOnClick',
        'style',
      ],
      transforms: {
        from: [
          {
            type: 'block',
            blocks: ['core/navigation-link'],
            transform: () => createBlock(NAV_BLOCK),
          },
        ],
      },
      edit: (props) => {
        const { attributes, setAttributes, context } = props;
        const { showSubmenuIcon, openSubmenusOnClick } = context || {};
        const { layout, show_flags, flag_aspect_ratio } = attributes;
        const aspectRatioClass = show_flags && flag_aspect_ratio ? `lmat-aspect-ratio-${flag_aspect_ratio.replace(':', '')}` : '';
        const blockProps = useBlockProps ? useBlockProps({ className: aspectRatioClass || undefined }) : {};

        const maybeSubmenuIcon =
          'dropdown' === layout && (showSubmenuIcon || openSubmenusOnClick)
            ? el('span', { className: 'wp-block-navigation__submenu-icon' }, el(SubmenuChevron))
            : null;

        return el(
          'div',
          blockProps,
          el(SwitcherControls, { attributes, setAttributes, allowedLayouts: ['horizontal', 'dropdown'] }),
          el(
            Disabled,
            {},
            el(
              'div',
              { className: 'wp-block-navigation-item' },
              ServerSideRender
                ? el(ServerSideRender, {
                    block: NAV_BLOCK,
                    attributes,
                    className: 'wp-block-navigation__container block-editor-block-list__layout',
                  })
                : el('div', {}, __('Language Switcher (Navigation) preview (SSR not available).', 'translate-words')),
              maybeSubmenuIcon
            )
          )
        );
      },
      save: () => null, // Rendered via PHP
    });
  
    // ---------------------------------------------------------------------------
    // Classic Menu → Navigation conversion hook
    // Replaces a menu item with URL "#lmat_switcher" by our NAV_BLOCK with options from meta._lmat_menu_item
    // WARNING: relies on an unstable filter that may change across WP versions.
    // ---------------------------------------------------------------------------
    function mapBlockTree(blocks, menuItems, blocksMapping, mapper) {
      const convert = (block) => {
        const replaced = mapper(block, menuItems, blocksMapping);
        const innerBlocks = (replaced.innerBlocks || []).map((b) => convert(b));
        return { ...replaced, innerBlocks };
      };
      return blocks.map(convert);
    }
  
    function blocksFilter(block, menuItems, blocksMapping) {
      if (block.name === 'core/navigation-link' && block.attributes && block.attributes.url === '#lmat_switcher') {
        const menuItem = (menuItems || []).find((m) => m && m.url === '#lmat_switcher');
        const meta = (menuItem && menuItem.meta && menuItem.meta._lmat_menu_item) || {};
        const attrs = 'layout' in meta || !('dropdown' in meta || 'show_names' in meta)
          ? meta
          : migrateLegacyAttributes(meta, navDefaults, 'dropdown');
        const newBlock = createBlock(NAV_BLOCK, attrs);
        if (menuItem && typeof menuItem.id !== 'undefined') {
          blocksMapping[menuItem.id] = newBlock.clientId;
        }
        return newBlock;
      }
      return block;
    }
  
    function menuItemsToBlocksFilter(blocks, menuItems) {
      return {
        ...blocks,
        innerBlocks: mapBlockTree(blocks.innerBlocks || [], menuItems || [], blocks.mapping || {}, blocksFilter),
      };
    }
  
    addFilter(
      'blocks.navigation.__unstableMenuItemsToBlocks',
      'linguator/include-language-switcher',
      menuItemsToBlocksFilter
    );
  })();

