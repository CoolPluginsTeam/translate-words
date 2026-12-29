import SettingsHeading from './settings-heading';
//Genral Tab Body

import { Badge, Accordion, Button, Checkbox, Container, Input, Label, RadioButton, Switch } from '@bsf/force-ui'
import apiFetch from "@wordpress/api-fetch"
import React, { useEffect, useState } from 'react'
import { toast } from 'sonner'; // importing toaster and toast for notification purpose
import { synchronizations } from '../utils'
import { getNonce } from '../utils'
import { Link, Globe, Focus, ListTodo, Shapes, RefreshCcw, Share2, Settings2, Menu } from 'lucide-react';
import { __, sprintf } from '@wordpress/i18n';
import { applyFilters } from '@wordpress/hooks';
import { ProUpgradeLink } from './pro-providers.js';

// Boolean settings added by Linguator Pro. Each one is shown only when its key is in the settings response.
// `requiresUrlLanguage`: the setting cannot work when the language is set from the content (force_lang 0).
const PRO_TOGGLES = [
    {
        key: 'share_slugs',
        title: __('Same Slug in Every Language', 'translate-words'),
        description: __('Use the same slug across languages (e.g., /about/ and /fr/about/) without extra suffixes or language codes.', 'translate-words'),
        requiresUrlLanguage: true,
    },
    {
        key: 'translate_url_bases',
        title: __('Translate URL Bases', 'translate-words'),
        description: __('Translate post type, category, and tag URL bases, e.g., /category/ to /categorie/', 'translate-words'),
    },
];

/**
 * Extra settings fields added by add-ons (such as Linguator Pro), shown under a switch of this tab while it is on.
 *
 * Filter `lmat.settings.general.extraFields` returns an array of fields:
 * - key:          option key, also its key in the settings response. The field is skipped when the key is absent.
 * - parentToggle: key of the switch the field is shown under.
 * - normalize:    optional, ( value ) => the value to compare and save.
 * - render:       ( { value, onChange, data, languages } ) => the field's element.
 */
const getExtraFields = (data) => {
    const fields = applyFilters('lmat.settings.general.extraFields', []);
    return (Array.isArray(fields) ? fields : []).filter(
        (field) => field && field.key && 'function' === typeof field.render && data[field.key] !== undefined
    );
};

const normalizeExtraValue = (field, value) => ('function' === typeof field.normalize ? field.normalize(value) : value);

const getExtraValues = (fields, data) => fields.reduce((values, field) => {
    values[field.key] = normalizeExtraValue(field, data[field.key]);
    return values;
}, {});

const sameExtraValue = (field, a, b) => JSON.stringify(normalizeExtraValue(field, a)) === JSON.stringify(normalizeExtraValue(field, b));

// Linguator Pro pricing page, shown on the locked Pro settings when Pro is not active.
const PRO_PRODUCT_URL = 'https://linguator.com/pricing/';
const getProUrl = (content) => `${PRO_PRODUCT_URL}?utm_source=twlmat_plugin&utm_medium=inside&utm_campaign=get_pro&utm_content=${content}`;

// Reads the current boolean value of each available Pro switch.
const getProToggleValues = (toggles, data) => toggles.reduce((values, toggle) => {
    values[toggle.key] = !!data[toggle.key];
    return values;
}, {});

// Pro switch values to save; a switch that needs the language in the URL is saved as off otherwise.
const getProTogglesToSave = (toggles, values, forceLang) => toggles.reduce((body, toggle) => {
    body[toggle.key] = toggle.requiresUrlLanguage && 0 === forceLang ? false : !!values[toggle.key];
    return body;
}, {});

const LockedTypes = ({ items }) => Object.entries(items).map(([slug, name]) => (
    <Checkbox
        key={slug}
        value={slug}
        size="sm"
        checked={false}
        disabled
        className="cursor-not-allowed"
        label={{
            description: '',
            heading: (
                <span className="lmat-content-type-label">
                    <span>{name}</span>
                    <a className="lmat-type-pro" href={getProUrl('setting_woocommerce_translate')}
                        target="_blank" rel="noopener noreferrer"
                        aria-label={sprintf(__('Get Linguator Pro to translate %s', 'translate-words'), name)}>
                        <Badge label={__('Pro', 'translate-words')} size="xs" variant="green" />
                    </a>
                    <code>{slug}</code>
                </span>
            ),
        }}
    />
));

const syncGroups = [
    { title: __('Content & media', 'translate-words'), keys: ['taxonomies', 'post_meta', 'post_format', '_thumbnail_id'] },
    { title: __('Page structure', 'translate-words'), keys: ['post_parent', 'menu_order', '_wp_page_template'] },
    { title: __('Publishing', 'translate-words'), keys: ['comment_status', 'ping_status', 'sticky_posts', 'post_date'] },
];
const syncOptions = new Map(synchronizations.map(option => [option.value, option]));

const General =  ({ data, setData }) => {

    const [browser, setBrowser] = useState(data.browser); //For Detect Browser Language
    const [mediaSupport, setMediaSupport] = useState(data.media_support); // For Media
    const [hideDefault, setHideDefault] = useState(data.hide_default); //For Hide URL language in URL modifications
    const [forceLang, setForceLang] = useState(data.force_lang); // Main Radio Options for URL modifications
    const [rewrite, setRewrite] = useState(data.rewrite); // if the first option is selected then for that radio options
    const [redirectLang, setRedirectLang] = useState(data.redirect_lang); // Front page URL contains the language code
    const redirectLangExample = window.lmat_settings.redirect_lang_example || {}; // Example URLs for the front page option
    const [domains, setDomains] = useState([]) // if 3rd option is selected then for that url inputs
    const currentDomain = 'https://example.com'; // Fixed example domain for the URL option previews
    const lockedPosts = data.locked_post_types || {};
    const lockedTerms = data.locked_taxonomies || {};
    const [AvailablePostTypes, setAvailablePostTypes] = useState([]); // Available Custom Post Types
    const [AvailableTaxonomies, setAvailableTaxonomies] = useState([]); // Available Custom Taxonomies
    const [selectedSynchronization, setSelectedSyncronization] = useState(data.sync); // Selected Synchronization options
    const [selectedPostTypes, setSelectedPostTypes] = useState(data.post_types); // Selected Custom Post Types
    const [selectedTaxonomies, setSelectedTaxonomies] = useState(data.taxonomies); //Selected Custom Taxonomies
    const disabledPostTypes= data.disabled_post_types || []; //Disabled Post Types (programmatically active)
    const [handleButtonDisabled, setHandleButtonDisabled] = useState(true)
    const [isSaving, setIsSaving] = useState(false)
    const selectedCount = synchronizations.filter(({ value }) => selectedSynchronization.includes(value)).length;
    const selectAllSync = selectedCount > 0 && selectedCount === synchronizations.length;
    const [selectAllPostTypes, setSelectAllPostTypes] = useState(false);
    const [selectAllTaxonomies, setSelectAllTaxonomies] = useState(false);
    const previousDomains = React.useRef([])
    const [lmatFeedbackData, setLmatFeedbackData] = useState(data.lmat_feedback_data !== undefined ? data.lmat_feedback_data : false); // For Usage Data Sharing
    const [selectedLanguageSwitchers, setSelectedLanguageSwitchers] = useState(data.lmat_language_switcher_options || ['default']); // Selected Language Switcher options
    const [showTerms, setShowTerms] = useState(false); // For showing/hiding terms box
    const [menuSyncVisibility, setMenuSyncVisibility] = useState(data.menu_sync_visibility !== undefined ? data.menu_sync_visibility : false); // For Menu Sync feature visibility
    // License tab URL, set while Linguator Pro is installed without an active license.
    const proLicenseUrl = window?.lmat_settings?.pro_license_url || '';
    // Pro switches: only the keys Linguator Pro registered are present in the settings response.
    const availableProToggles = PRO_TOGGLES.filter((toggle) => data[toggle.key] !== undefined && !proLicenseUrl);
    const [proToggles, setProToggles] = useState(() => getProToggleValues(availableProToggles, data));
    // Add-on fields shown under a Pro switch (see getExtraFields).
    const extraFields = getExtraFields(data);
    const [extraValues, setExtraValues] = useState(() => getExtraValues(extraFields, data));
    const savedExtraValues = JSON.stringify(getExtraValues(extraFields, data));

    // Show the saved values after each save: the server cleans them.
    useEffect(() => {
        setExtraValues(getExtraValues(extraFields, data));
    }, [savedExtraValues]);


    //make the Domains in a suitable way to view
    useEffect(() => {
        let newDomains = window.lmat_settings.languages.map((item) => {
            const code = item.slug;
            return {
                value: data.domains[code] || "",
                name: item.name,
                locale: item.locale,
                code: code
            };
        });
        setDomains(newDomains);
        previousDomains.current = newDomains;
    }, []);



    //Check if any changes happen to enable or disable the save button
    useEffect(() => {
        let sameChecker = {
            browser: true,
            mediaSupport: true,
            hideDefault: true,
            forceLang: true,
            rewrite: true,
            redirectLang: true,
            domains: true,
            selectedSynchronization: true,
            selectedPostTypes: true,
            selectedTaxonomies: true,
            selectedLanguageSwitchers: true,
            menuSyncVisibility: true
        }
        // Only include lmatFeedbackData in the checker if the setting is available
        if (data.lmat_feedback_data !== undefined) {
            sameChecker.lmatFeedbackData = true;
        }
        if (forceLang !== data.force_lang) {
            sameChecker.forceLang = false

        }

        if (hideDefault !== data.hide_default) {
            sameChecker.hideDefault = false
        }

        if (browser !== data.browser) {
            sameChecker.browser = false

        }

        if (data.lmat_feedback_data !== undefined && lmatFeedbackData !== data.lmat_feedback_data) {
            sameChecker.lmatFeedbackData = false
        }

        if (rewrite !== data.rewrite) {
            sameChecker.rewrite = false
        }

        if (redirectLang !== data.redirect_lang) {
            sameChecker.redirectLang = false
        }


        if (mediaSupport !== data.media_support) {
            sameChecker.mediaSupport = false
        }

        // For menu_sync_visibility, handle both defined and undefined cases
        const menuSyncBackendValue = data.menu_sync_visibility !== undefined ? data.menu_sync_visibility : false;
        if (menuSyncVisibility !== menuSyncBackendValue) {
            sameChecker.menuSyncVisibility = false
        }
        for (const toggle of availableProToggles) {
            if (proToggles[toggle.key] !== !!data[toggle.key]) {
                sameChecker.proToggles = false
                break;
            }
        }
        for (const field of extraFields) {
            if (!sameExtraValue(field, extraValues[field.key], data[field.key])) {
                sameChecker.extraFields = false
                break;
            }
        }
        for (const value of previousDomains.current) {
            if (!domains.includes(value) || previousDomains.current.length != domains.length) {
                sameChecker.domains = false
                break;
            }
        }
        if (data.post_types.length != selectedPostTypes.length) {
            sameChecker.selectedPostTypes = false
        } else {
            for (const value of data.post_types) {
                if (!selectedPostTypes.includes(value)) {
                    sameChecker.selectedPostTypes = false
                    break;
                }
            }
        }


        if (data.taxonomies.length != selectedTaxonomies.length) {
            sameChecker.selectedTaxonomies = false
        } else {
            for (const value of data.taxonomies) {
                if (!selectedTaxonomies.includes(value)) {
                    sameChecker.selectedTaxonomies = false
                    break;
                }
            }
        }


        if (data.sync.length != selectedSynchronization.length) {
            sameChecker.selectedSynchronization = false
        } else {
            for (const value of data.sync) {
                if (!selectedSynchronization.includes(value)) {
                    sameChecker.selectedSynchronization = false
                    break;
                }
            }
        }

        if (data.lmat_language_switcher_options && data.lmat_language_switcher_options.length != selectedLanguageSwitchers.length) {
            sameChecker.selectedLanguageSwitchers = false
        } else if (data.lmat_language_switcher_options) {
            for (const value of data.lmat_language_switcher_options) {
                if (!selectedLanguageSwitchers.includes(value)) {
                    sameChecker.selectedLanguageSwitchers = false
                    break;
                }
            }
        }

        let flag = true;
        for (const key in sameChecker) {
            if (!sameChecker[key]) {
                flag = false;
                setHandleButtonDisabled(false)
                break;
            }
        }
        if (flag) {
            setHandleButtonDisabled(true)
        }
    }, [browser, mediaSupport, hideDefault, forceLang, rewrite, redirectLang, domains, selectedSynchronization, selectedPostTypes, selectedTaxonomies, lmatFeedbackData, selectedLanguageSwitchers, menuSyncVisibility, proToggles, extraValues, savedExtraValues])

    //Make the post types and taxonomies from  posttype->posttype_name   to {value: postype ,label:posttype_name (posttype)}
    useEffect(() => {
        const newAvailableTaxonomies = Object.keys(data.available_taxonomies).map(key => ({
            value: data.available_taxonomies[key].taxonomy_key,
            label: data.available_taxonomies[key].taxonomy_name + " ( " + data.available_taxonomies[key].taxonomy_key + " )"
        }));
        setAvailableTaxonomies(newAvailableTaxonomies);

        const newAvailablePostTypes = data.available_post_types.map(post_type => ({
            value: post_type.post_type_key,
            label: post_type.post_type_name + " ( " + post_type.post_type_key + " )"
        }));
        setAvailablePostTypes(newAvailablePostTypes);
    }, [data.taxonomies, data.post_types]);

    //Handle checkboxes of PostType
    const handlePostTypeChange = (postType) => {
        setHandleButtonDisabled(false)
        setSelectedPostTypes(prev => {
            if (prev.includes(postType)) {
                return prev.filter(item => item !== postType);
            } else {
                return [...prev, postType];
            }
        });

    };

    //Handle Checkboxes of taxonomies
    const handleTaxonomyChange = (taxonomy) => {
        setHandleButtonDisabled(false)
        setSelectedTaxonomies(prev => {
            if (prev.includes(taxonomy)) {
                return prev.filter(item => item !== taxonomy);
            } else {
                return [...prev, taxonomy];
            }
        });

    };

    //Handle Checkboxes of Synchronization
    const handleSynchronizationChange = (synchronization) => {
        setHandleButtonDisabled(false)
        setSelectedSyncronization(prev => {
            if (prev.includes(synchronization)) {
                return prev.filter(item => item !== synchronization);
            } else {
                return [...prev, synchronization];
            }
        });

    };



    const handleSelectAllSync = () => {
        setHandleButtonDisabled(false);
        setSelectedSyncronization(selectAllSync ? [] : synchronizations.map(({ value }) => value));
    };

    //Handle Select All Post Types

    const handleSelectAllPostTypes = () => {
        setHandleButtonDisabled(false);
        if (selectAllPostTypes) {
            // Deselect all (except disabled ones)
            const enabledPostTypes = selectedPostTypes.filter(postType => {
                const isDisabled = Array.isArray(disabledPostTypes) && disabledPostTypes.some(disabledType => {
                    const postTypeKey = typeof disabledType === 'object' ? disabledType.post_type_key : disabledType;
                    return postTypeKey === postType;
                });
                return isDisabled;
            });
            setSelectedPostTypes(enabledPostTypes);
            setSelectAllPostTypes(false);
        } else {
            // Select all (only enabled ones)
            const enabledPostTypes = AvailablePostTypes.filter(postType => {
                const isDisabled = Array.isArray(disabledPostTypes) && disabledPostTypes.some(disabledType => {
                    const postTypeKey = typeof disabledType === 'object' ? disabledType.post_type_key : disabledType;
                    return postTypeKey === postType.value;
                });
                return !isDisabled;
            });
            const enabledPostTypeValues = enabledPostTypes.map(postType => postType.value);
            setSelectedPostTypes(enabledPostTypeValues);
            setSelectAllPostTypes(true);
        }
    };



    // Update selectAllPostTypes state when individual post type items change
    React.useEffect(() => {
        if (AvailablePostTypes.length > 0) {
            const enabledPostTypes = AvailablePostTypes.filter(postType => {
                const isDisabled = Array.isArray(disabledPostTypes) && disabledPostTypes.some(disabledType => {
                    const postTypeKey = typeof disabledType === 'object' ? disabledType.post_type_key : disabledType;
                    return postTypeKey === postType.value;
                });
                return !isDisabled;
            });
            const enabledPostTypeValues = enabledPostTypes.map(postType => postType.value);
            const allEnabledSelected = enabledPostTypeValues.every(value => selectedPostTypes.includes(value));
            setSelectAllPostTypes(allEnabledSelected && enabledPostTypeValues.length > 0);
        }
    }, [selectedPostTypes, AvailablePostTypes]);

    //Handle Select All Taxonomies
    const handleSelectAllTaxonomies = () => {
        setHandleButtonDisabled(false);
        if (selectAllTaxonomies) {
            // Deselect all
            setSelectedTaxonomies([]);
            setSelectAllTaxonomies(false);
        } else {
            // Select all
            const allTaxonomyValues = AvailableTaxonomies.map(taxonomy => taxonomy.value);
            setSelectedTaxonomies(allTaxonomyValues);
            setSelectAllTaxonomies(true);
        }
    };

    // Update selectAllTaxonomies state when individual taxonomy items change
    React.useEffect(() => {
        if (AvailableTaxonomies.length > 0) {
            const allTaxonomyValues = AvailableTaxonomies.map(taxonomy => taxonomy.value);
            const allSelected = allTaxonomyValues.every(value => selectedTaxonomies.includes(value));
            setSelectAllTaxonomies(allSelected && selectedTaxonomies.length > 0);
        }
    }, [selectedTaxonomies, AvailableTaxonomies]);

    // Handle terms box visibility
    const handleTermsToggle = (e) => {
        e.preventDefault();
        setShowTerms(!showTerms);
    };

    //Save Setting Function 
    async function SaveSettings() {
        try {
            if (isSaving) return;
            setIsSaving(true);
            let reloadCheck = false;
            let apiBody;
            if (forceLang === 3) {
                let final_domain = {};
                let used_hosts = [];

                // Validate domains before processing
                for (const domain of domains) {
                    // Check if domain is empty
                    if (!domain.value || domain.value.trim() === '') {
                        throw new Error(__("Domain URL is required for all languages", "translate-words"));
                    }

                    // Check if domain has proper protocol
                    if (!domain.value.includes("http://") && !domain.value.includes("https://")) {
                        throw new Error(__("Please enter valid URLs with http:// or https://", "translate-words"));
                    }
                    final_domain[domain.code] = domain.value;

                }
                //API Body
                apiBody = {
                    hide_default: hideDefault,
                    browser: forceLang === 3 ? false : browser,
                    media_support: mediaSupport,
                    force_lang: forceLang,
                    rewrite: rewrite,
                    redirect_lang: redirectLang,
                    domains: final_domain,
                    sync: selectedSynchronization,
                    post_types: selectedPostTypes,
                    taxonomies: selectedTaxonomies,
                    menu_sync_visibility: menuSyncVisibility,
                }



                // Only include lmat_feedback_data if the setting is available
                if (data.lmat_feedback_data !== undefined) {
                    apiBody.lmat_feedback_data = lmatFeedbackData;
                }
            } else {
                apiBody = {
                    hide_default: hideDefault,
                    browser: forceLang === 3 ? false : browser,
                    media_support: mediaSupport,
                    force_lang: forceLang,
                    rewrite: rewrite,
                    redirect_lang: redirectLang,
                    sync: selectedSynchronization,
                    post_types: selectedPostTypes,
                    taxonomies: selectedTaxonomies,
                    menu_sync_visibility: menuSyncVisibility,
                }

                // Only include lmat_feedback_data if the setting is available
                if (data.lmat_feedback_data !== undefined) {
                    apiBody.lmat_feedback_data = lmatFeedbackData;
                }
            }
            // Pro switches (none without Linguator Pro).
            const proBody = getProTogglesToSave(availableProToggles, proToggles, forceLang)
            apiBody = { ...apiBody, ...proBody }
            setProToggles(proBody)
            setData(prev => ({
                ...prev,
                ...apiBody
            }))
            // Add-on fields are shown from the saved response only: the server cleans them and can reject them.
            const requestBody = { ...apiBody }
            extraFields.forEach((field) => {
                requestBody[field.key] = normalizeExtraValue(field, extraValues[field.key])
            })
            //API Call
            const response = apiFetch({
                path: 'lmat/v1/settings',
                method: 'POST',
                'headers': {
                    'Content-Type': 'application/json',
                    'X-WP-Nonce': getNonce()
                },
                body: JSON.stringify(requestBody)
            })
                .then((response) => {
                    setData(prev => ({ ...prev, ...response }))
                    if(reloadCheck){
                        window.location.reload();
                    }
                })
                .catch(error => {
                    // Handle domain validation errors from backend
                    if (error?.code && error?.code.includes('domain')) {
                        throw new Error(error.message);
                    }
                    if (error?.code === "missing_domains" || 
                        error?.code === "invalid_domain_format" || 
                        error?.code === "duplicate_domain" || 
                        error?.code === "empty_domain" || 
                        error?.code === "invalid_language" || 
                        error?.code === "missing_language_domain") {
                        throw new Error(error.message);
                    }
                    // Handle general API errors
                    if (error?.message) {
                        throw new Error(error.message);
                    }
                    throw new Error(__("Something went wrong", 'translate-words'));
                });

            toast.promise(response, {
                loading: __('Saving Settings', 'translate-words'),
                success: __('Settings Saved', 'translate-words'),
                error: (error) => error.message
            })
            await response
                .then(() => {
                    setHandleButtonDisabled(true)
                })
                .catch(() => { })
                .finally(() => {
                    setIsSaving(false)
                })

        } catch (error) {
            setIsSaving(false)
            // Handle domain validation errors
            if (error.message.includes(__("Please enter valid URLs", "translate-words")) ||
                error.message.includes(__("Domain URL is required", "translate-words")) ||
                error.message.includes(__("Invalid URL format", "translate-words")) ||
                error.message.includes(__("Invalid domain format", "translate-words")) ||
                error.message.includes(__("Duplicate domain host", "translate-words")) ||
                error.message.includes("domain") || error.message.includes("Domain")) {
                toast.error(error.message);
            } else if (error.message.includes(__("Linguator was unable to access", "translate-words"))) {
                toast.error(error.message);
            } else {
                toast.error(error.message || __("Something went wrong", "translate-words"));
            }
        }
    }


    //label and descriptions of URL modifications
    const urlCheckboxes = [{
        description: sprintf(__('%s/en/my-post', 'translate-words'), currentDomain),
        description2: sprintf(__('%s/hi/my-post', 'translate-words'), currentDomain),
        heading: __("Different languages in directories", 'translate-words'),
        value: 1
    }, {

        description: sprintf(__('%sen.%s/my-post', 'translate-words'), currentDomain.match(/^https?:\/\//)[0], currentDomain.replace(/^https?:\/\//, '')),
        description2: sprintf(__('%shi.%s/my-post', 'translate-words'), currentDomain.match(/^https?:\/\//)[0], currentDomain.replace(/^https?:\/\//, '')),
        heading: __("Subdomain per language", 'translate-words'),
        value: 2
    }, {
        description: __('Map separate top-level domains to each language.', 'translate-words'),
        description2: '',
        heading: __("A different domain per language", 'translate-words'),
        value: 3
    }]

    const directoryNamesLinks = [{
        description: sprintf(__('%s/en/', 'translate-words'), currentDomain),
        heading: __("Remove /language/ in pretty permalinks", 'translate-words'),
        value: true
    }, {
        description: sprintf(__('%s/language/en', 'translate-words'), currentDomain),
        heading: __("Keep /language/ in pretty permalinks", 'translate-words'),
        value: false
    },]
    return (
        <>
            <Container className='lmat-page-panel lmat-general' cols="1" containerType='grid'>
                <SettingsHeading description={__('Configure URL routing, translatable content types, and automatic synchronization across languages.', 'translate-words')}>

                        <h1 className='font-bold'>{__('General Settings', 'translate-words')}</h1>
                        <Button
                            disabled={handleButtonDisabled || isSaving}
                            className=""
                            iconPosition="left"
                            size="md"
                            tag="button"
                            type="button"
                            onClick={SaveSettings}
                            variant="primary"
                        >
                            {__('Save Settings', 'translate-words')}
                        </Button>

                </SettingsHeading>
                <hr className="w-full border-b-0 border-x-0 border-t border-solid border-t-border-subtle" />
                {/* URL modifications section */}
                <Container cols="1" containerType='grid' className='lmat-card lmat-url-card' >
                    <Container.Item>
                        <div className="lmat-icon-copy"><Label size='md' className='font-bold flex items-center gap-2'>
                            <Link className="flex-shrink-0 size-5 text-icon-secondary" />
                            {__('Language URL Format', 'translate-words')}
                        </Label></div>
                    </Container.Item>
                    <Container containerType='grid' className='lmat-url-columns'>
                        <Container.Item >
                            <p className='lmat-field-caption'>{__('Routing Structure', 'translate-words')}</p>
                            <RadioButton.Group
                                columns={1}
                                size="sm">
                                {
                                    urlCheckboxes.map((checkbox, index) => (
                                        <RadioButton.Button
                                            badgeItem={<Badge className="mr-2" size="sm" type="rounded" variant="green" />}
                                            label={{
                                                heading: checkbox.heading,
                                                description: (
                                                    <>
                                                        {checkbox.description}
                                                        {checkbox.description2 && (
                                                            <>
                                                                <br />
                                                                {checkbox.description2}
                                                            </>
                                                        )}
                                                    </>
                                                )
                                            }}
                                            reversePosition={true}
                                            value={checkbox.value}
                                            key={index}
                                            checked={forceLang === checkbox.value}
                                            onChange={() => {
                                                setForceLang(checkbox.value);
                                            }}
                                        />
                                    ))
                                }
                            </RadioButton.Group>
                        </Container.Item>
                        {/* Each setting in this column gets its own caption, so the checkboxes do not read as options of the radio group. */}
                        <Container.Item>
                            {
                                forceLang === 3 &&
                                <p className='lmat-field-caption'>{__('Language Domains', 'translate-words')}</p>
                            }
                            {
                                forceLang === 3 &&
                                <div className='lmat-domain-fields'>
                                    {
                                        domains.map((domain, index) => (
                                            <div className="lmat-domain-field" key={domain.code}>
                                                <label htmlFor={`input-element-${index}`}>
                                                    <span>{domain.name} <span className="lmat-domain-required" aria-hidden="true">*</span></span>
                                                    <span className="lmat-domain-locale">{domain.locale}</span>
                                                </label>
                                                <Input
                                                    aria-required="true"
                                                    placeholder="https://example.com"
                                                    id={`input-element-${index}`}
                                                    size="sm"
                                                    type="text"
                                                    value={domain.value}
                                                    onChange={(value) => {
                                                        const updatedDomains = domains.map((d, i) => {
                                                            if (index === i) {
                                                                return { ...d, value: value };
                                                            }
                                                            return d;
                                                        });
                                                        setDomains(updatedDomains);
                                                    }}
                                                />
                                            </div>
                                        ))
                                    }
                                </div>
                            }
                            {/* Hide URL language info for default language */}
                            {
                                forceLang !== 3 &&
                                <p className='lmat-field-caption'>{__('Default Language URL', 'translate-words')}</p>
                            }
                            {
                                forceLang !== 3 &&
                                <Checkbox
                                    label={{
                                        heading: __('Hide URL language info for default language', 'translate-words'),
                                        description: __('Keep default language URLs clean without a prefix.', 'translate-words')
                                    }}
                                    size="sm"
                                    className='cursor-pointer'
                                    checked={hideDefault}
                                    onChange={() => {
                                        setHideDefault(!hideDefault);
                                    }}
                                />
                            }
                            {/* Remove or Keep /language/ in pretty permalinks */}
                            {
                                forceLang === 1 &&
                                <p className='lmat-field-caption'>{__('Permalink Prefix', 'translate-words')}</p>
                            }
                            {
                                forceLang === 1 &&
                                <RadioButton.Group
                                    columns={1}
                                    className="break-all"
                                    size="sm">
                                    {
                                        directoryNamesLinks.map((checkbox, index) => (
                                            <RadioButton.Button
                                                badgeItem={<Badge className="mr-2" size="sm" type="rounded" variant="green" />}
                                                label={{
                                                    description: checkbox.description,
                                                    heading: checkbox.heading
                                                }}
                                                reversePosition={true}
                                                value={checkbox.value}
                                                key={index}
                                                checked={rewrite === checkbox.value}
                                                onChange={() => {
                                                    setRewrite(checkbox.value);
                                                }}
                                            />
                                        ))
                                    }
                                </RadioButton.Group>
                            }
                            {/* Front page URL contains the language code */}
                            {
                                forceLang < 2 && redirectLangExample.home &&
                                <p className='lmat-field-caption'>{__('Front Page URL', 'translate-words')}</p>
                            }
                            {
                                forceLang < 2 && redirectLangExample.home &&
                                <Checkbox
                                    label={{
                                        heading: __('The front page URL contains the language code instead of the page name or page id', 'translate-words'),
                                        description: sprintf(__('Example: %1$s instead of %2$s', 'translate-words'), redirectLangExample.home, redirectLangExample.page)
                                    }}
                                    size="sm"
                                    className='cursor-pointer'
                                    checked={redirectLang}
                                    onChange={() => {
                                        setRedirectLang(!redirectLang);
                                    }}
                                />
                            }

                        </Container.Item>
                    </Container>
                    <p className='lmat-section-note'>{__('Decide how your website’s URLs will display different languages for visitors.', 'translate-words')}</p>
                </Container>
                <hr className="w-full border-b-0 border-x-0 border-t border-solid border-t-border-subtle" />
                <div className='lmat-card lmat-content-card'>
                {/* Custom Post Types section */}
                <Container cols="1" containerType='grid' >
                    <Container.Item className='switcher'>
                       <div>
                         <div className="lmat-icon-copy"><Label size='md' className='font-bold flex items-center gap-2'>
                            <ListTodo className="flex-shrink-0 size-5 text-icon-secondary" />
                            {__('Custom Post Types', 'translate-words')}
                        </Label>
                        </div>
                       </div>
                        {AvailablePostTypes.length > 0 && (
                            <div className='flex justify-end gap-2 pr-0 lg:pr-[30%]'>
                                <Label size='sm' className='cursor-pointer items-start' htmlFor="select-all-post-types">
                                    {__('Select All', 'translate-words')}
                                </Label>
                                <Switch
                                    aria-label="Select All Post Types"
                                    id="select-all-post-types"
                                    value={selectAllPostTypes}
                                    onChange={()=>{handleSelectAllPostTypes()}}
                                    size="sm"
                                />
                            </div>
                        )}
                    </Container.Item>
                    <Container.Item className='lmat-check-grid'>
                        {
                            AvailablePostTypes.length === 0 && !Object.keys(lockedPosts).length ?
                                <div style={{ color: "red" }}>
                                    {__('No Custom Post Types Available', 'translate-words')}
                                </div> :
                                <div className='lmat-check-grid'>
                                    {
                                        AvailablePostTypes.map((postType, index) => {
                                            const isDisabled = Array.isArray(disabledPostTypes) && disabledPostTypes.some(disabledType => {
                                                // Handle both string and object formats
                                                const postTypeKey = typeof disabledType === 'object' ? disabledType.post_type_key : disabledType;
                                                return postTypeKey === postType.value;
                                            });
                                            return (
                                                <Checkbox
                                                    label={{
                                                        description: '',
                                                        heading: <span className="lmat-content-type-label"><span>{postType.label.replace(/\s*\([^)]*\)\s*$/, '')}{isDisabled && <small title={__('This post type is enabled automatically by Linguator or another plugin/theme, so it cannot be turned off here.', 'translate-words')}>{__('Always enabled ', 'translate-words')}</small>}</span><code>{postType.value}</code></span>
                                                    }}
                                                    className={isDisabled ? 'cursor-not-allowed opacity-60' : 'cursor-pointer'}
                                                    value={postType.value}
                                                    checked={isDisabled ? true : selectedPostTypes.includes(postType.value)}
                                                    disabled={isDisabled}
                                                    key={index}
                                                    size="sm"
                                                    onChange={() => handlePostTypeChange(postType.value)}
                                                />
                                            );
                                        })
                                    }
                                    <LockedTypes items={lockedPosts} />
                                </div>
                        }
                    </Container.Item>
                    {AvailablePostTypes.length > 0 && (
                        <p className='lmat-section-note'>{__("Enable translation for custom post types such as products or events.", 'translate-words')}</p>
                    )}
                </Container>
                <hr className="w-full border-b-0 border-x-0 border-t border-solid border-t-border-subtle" />
                {/* Custom Taxonomies section */}
                <Container cols="1" containerType='grid' >
                    <Container.Item className='switcher'>
                        <div>
                            <div className="lmat-icon-copy"><Label size='md' className='font-bold flex items-center gap-2'>
                            <Shapes className="flex-shrink-0 size-5 text-icon-secondary" />
                            {__('Custom Taxonomies', 'translate-words')}
                        </Label>
                        </div>
                        </div>
                        {AvailableTaxonomies.length > 0 && (
                            <div className='flex justify-end gap-2' >
                                <Label size='sm' className='cursor-pointer items-start' htmlFor="select-all-taxonomies">
                                    {__('Select All', 'translate-words')}
                                </Label>
                                <Switch
                                    aria-label="Select All Taxonomies"
                                    id="select-all-taxonomies"
                                    value={selectAllTaxonomies}
                                    onChange={handleSelectAllTaxonomies}
                                    size="sm"
                                />
                            </div>
                        )}
                    </Container.Item>
                    <Container.Item className='lmat-check-grid'>
                        {
                            AvailableTaxonomies.length === 0 && !Object.keys(lockedTerms).length ?
                                <div style={{ color: "red" }}>
                                    {__('No Custom Taxonomies Available', 'translate-words')}
                                </div> :
                                <div className='lmat-check-grid'>
                                    {
                                        AvailableTaxonomies.map((taxonomy, index) => (
                                            <Checkbox
                                                label={{
                                                    description: '',
                                                    heading: <span className="lmat-content-type-label"><span>{taxonomy.label.replace(/\s*\([^)]*\)\s*$/, '')}</span><code>{taxonomy.value}</code></span>
                                                }}
                                                className='cursor-pointer'
                                                value={taxonomy.value}
                                                checked={selectedTaxonomies.includes(taxonomy.value)}
                                                key={index}
                                                size="sm"
                                                onChange={() => handleTaxonomyChange(taxonomy.value)}
                                            />
                                        ))
                                    }
                                    <LockedTypes items={lockedTerms} />
                                </div>
                        }
                    </Container.Item>
                    {AvailableTaxonomies.length > 0 && (
                        <p className='lmat-section-note'>{__('Choose which custom taxonomies are available for translation.', 'translate-words')}</p>
                    )}
                </Container>
                </div>
                <section className="lmat-card lmat-sync-card" aria-labelledby="lmat-sync-title">
                    <div className="lmat-sync-header">
                        <div className="lmat-icon-copy"><Label size='md' className='font-bold flex items-center gap-2' id="lmat-sync-title">
                            <RefreshCcw className="flex-shrink-0 size-5 text-icon-secondary" aria-hidden="true" />
                            {__('Synchronization', 'translate-words')}
                        </Label>
                        </div>
                        <div className='flex justify-end gap-2' >
                            <Label size='sm' className='cursor-pointer items-start' htmlFor="select-all-sync">
                                {__('Select All', 'translate-words')}
                            </Label>
                            <Switch
                                aria-label="Select All Synchronization Options"
                                id="select-all-sync"
                                value={selectAllSync}
                                onChange={handleSelectAllSync}
                                size="sm"
                            />
                        </div>
                    </div>
                    <div className="lmat-sync-grid">
                        {syncGroups.map(({ title, keys }) => (
                            <fieldset key={keys[0]}>
                                <legend>{title}</legend>
                                {keys.map(key => syncOptions.get(key)).filter(Boolean).map(({ label, value }) => (
                                    <Checkbox
                                        key={value}
                                        label={{ heading: label, description: '' }}
                                        className='cursor-pointer'
                                        value={value}
                                        checked={selectedSynchronization.includes(value)}
                                        size="sm"
                                        onChange={() => handleSynchronizationChange(value)}
                                    />
                                ))}
                            </fieldset>
                        ))}
                    </div>
                    <p>{__('Keep metadata and structural properties synced across translated content.', 'translate-words')}</p>
                </section>
                <div className='lmat-card lmat-toggles-card'>
                {/* Detect Browser Language section */}
                <div className='switcher'>
                    <Container.Item >
                        <h3 className='flex items-center gap-2'>
                            <Globe className="flex-shrink-0 size-5 text-icon-secondary" />
                            {__('Detect Browser Language', 'translate-words')}
                        </h3>
                        <p>
                            {__("Display the homepage in the visitor's preferred browser language.", 'translate-words')}
                        </p>
                    </Container.Item>
                    <Container.Item className='flex items-center justify-end' >
                        {
                            forceLang === 3 ?
                                <Switch
                                    aria-label="Switch Element"
                                    id="browser-support"
                                    onChange={() => {
                                        setBrowser(!browser)

                                    }}
                                    disabled={true}
                                    value={browser}
                                    size="sm"
                                /> :
                                <Switch
                                    aria-label="Switch Element"
                                    id="browser-support"
                                    onChange={() => {
                                        setBrowser(!browser)
                                    }}
                                    value={browser}
                                    size="sm"
                                />
                        }
                    </Container.Item>
                </div>

                <hr className="w-full border-b-0 border-x-0 border-t border-solid border-t-border-subtle" />
                {/* Media section */}
                <div className='switcher'>
                    <Container.Item>
                        <h3 className='flex items-center gap-2'>
                            <Focus className="flex-shrink-0 size-5 text-icon-secondary" />
                            {__('Media Translation', 'translate-words')}
                        </h3>
                        <p>
                            {__('Translate media titles, alt text, captions, and descriptions without changing the original files.', 'translate-words')}
                        </p>
                    </Container.Item>
                    <Container.Item className='flex items-center justify-end' >
                        <Switch
                            aria-label="Switch Element"
                            id="media-support"
                            onChange={() => {
                                setMediaSupport(!mediaSupport)
                            }}
                            size="sm"
                            value={mediaSupport}
                        />
                    </Container.Item>
                </div>

                <hr className="w-full border-b-0 border-x-0 border-t border-solid border-t-border-subtle" />
                {/* Menu Sync section */}
                <div className='switcher'>
                    <Container.Item>
                        <h3 className='flex items-center gap-2'>
                            <Menu className="flex-shrink-0 size-5 text-icon-secondary" />
                            {__('Menu Sync', 'translate-words')}
                        </h3>
                        <p>
                            {__('Automatically sync navigation menu structures across languages.', 'translate-words')}
                        </p>
                    </Container.Item>
                    <Container.Item className='flex items-center justify-end' >
                        <Switch
                            aria-label="Switch Element"
                            id="menu-sync-visibility"
                            onChange={() => {
                                setMenuSyncVisibility(!menuSyncVisibility)
                            }}
                            size="sm"
                            value={menuSyncVisibility}
                        />
                    </Container.Item>
                </div>

                {/* Linguator Pro sections */}
                {PRO_TOGGLES.map((toggle) => {
                    // Without Linguator Pro the setting is absent: show it locked, linking to the Pro page.
                    // With Pro installed but unlicensed, it is locked too and links to the License tab.
                    const locked = data[toggle.key] === undefined || '' !== proLicenseUrl;
                    const unavailable = !locked && toggle.requiresUrlLanguage && 0 === forceLang;
                    const proUrl = proLicenseUrl || getProUrl(`settings_${toggle.key}`);
                    return (
                        <React.Fragment key={toggle.key}>
                            <hr className="w-full border-b-0 border-x-0 border-t border-solid border-t-border-subtle" />
                            <div className='switcher'>
                                <Container.Item>
                                    <h3 className='flex items-center gap-2'>
                                        <Link className="flex-shrink-0 size-5 text-icon-secondary" />
                                        {toggle.title}
                                        {locked && (
                                            <a href={proUrl} target='_blank' rel='noopener noreferrer' className='no-underline'>
                                                <Badge label={__('Pro', 'translate-words')} size="xs" variant="green" />
                                            </a>
                                        )}
                                    </h3>
                                    <p>
                                        {toggle.description}
                                        {locked && (
                                            <>
                                                {' '}
                                                <ProUpgradeLink href={proUrl} />
                                            </>
                                        )}
                                    </p>
                                    {unavailable && (
                                        <p className='text-red-600'>
                                            {__('Not available while the language is set from the content. Choose a URL format that includes the language to use it.', 'translate-words')}
                                        </p>
                                    )}
                                </Container.Item>
                                <Container.Item className='flex items-center justify-end' >
                                    {locked ? (
                                        <Switch
                                            aria-label={sprintf(
                                                /* translators: %s: setting name */
                                                __('%s (available in Linguator Pro)', 'translate-words'),
                                                toggle.title
                                            )}
                                            id={`lmat-pro-${toggle.key}`}
                                            disabled
                                            size="sm"
                                            value={false}
                                        />
                                    ) : (
                                    <Switch
                                        aria-label={toggle.title}
                                        id={`lmat-pro-${toggle.key}`}
                                        disabled={unavailable}
                                        onChange={() => {
                                            setProToggles(prev => ({ ...prev, [toggle.key]: !prev[toggle.key] }))
                                        }}
                                        size="sm"
                                        value={unavailable ? false : !!proToggles[toggle.key]}
                                    />
                                    )}
                                </Container.Item>
                            </div>
                            {/* Add-on fields of this switch, shown while it is on. */}
                            {!locked && !unavailable && proToggles[toggle.key] && extraFields
                                .filter((field) => field.parentToggle === toggle.key)
                                .map((field) => (
                                    <Container.Item key={field.key} className='mt-4' >
                                        {field.render({
                                            value: extraValues[field.key],
                                            onChange: (value) => setExtraValues(prev => ({ ...prev, [field.key]: value })),
                                            data,
                                            languages: window.lmat_settings.languages || [],
                                        })}
                                    </Container.Item>
                                ))}
                        </React.Fragment>
                    );
                })}


                {data.lmat_feedback_data !== undefined && (
                    <>
                        <hr className="w-full border-b-0 border-x-0 border-t border-solid border-t-border-subtle" />
                        <div className='switcher'>
                            <Container.Item>
                                <h3 className='flex items-center gap-2'>
                                    <Share2 className="flex-shrink-0 size-5 text-icon-secondary" />
                                    {__('Usage Data Sharing', 'translate-words')}
                                </h3>
                                <div>
                                    <span>{__('Help us make this plugin more compatible with your site by sharing non-sensitive site data. ', 'translate-words')}</span>
                                    <a href="#" className="lmat-see-terms" onClick={handleTermsToggle}>[{showTerms ? 'Hide terms' : 'See terms'}]</a>
                                    <div id="termsBox" className="lmat-terms-box" style={{display: showTerms ? 'block' : 'none', paddingLeft: '20px', marginTop: '10px', fontSize: '12px', color: '#999'}}>
                                        <p>{__("Opt in to receive email updates about security improvements, new features, helpful tutorials, and occasional special offers. We'll collect:", 'translate-words')} <a href='https://my.coolplugins.net/terms/usage-tracking/' target='_blank' rel="noopener noreferrer">Click Here</a></p>
                                        <ul style={{listStyleType: 'auto', paddingLeft: '20px'}}>
                                            <li>{__("Your website home URL and WordPress admin email.", 'translate-words')}</li>
                                            <li>{__("To check plugin compatibility, we will collect the following: list of active plugins and themes, server type, MySQL version, WordPress version, memory limit, site language, database prefix, translation statistics and plugin settings.", 'translate-words')}</li>
                                        </ul>
                                    </div>
                                </div>
                            </Container.Item>
                            <Container.Item className='flex items-center justify-end' >
                                <Switch
                                    aria-label="Switch Element"
                                    id="lmat_feedback_data"
                                    onChange={() => {

                                        setLmatFeedbackData(!lmatFeedbackData)
                                    }}
                                    size="sm"
                                    value={lmatFeedbackData}
                                />
                            </Container.Item>
                        </div>
                    </>
                )}
                <hr className="w-full border-b-0 border-x-0 border-t border-solid border-t-border-subtle" />
                </div>
                <Container className='lmat-secondary-save flex items-center justify-end'>
                    <Container.Item className='flex gap-6'>
                        <Button
                            disabled={handleButtonDisabled || isSaving}
                            className=""
                            iconPosition="left"
                            size="md"
                            tag="button"
                            type="button"
                            onClick={SaveSettings}
                            variant="primary"
                        >
                            {__('Save Settings', 'translate-words')}
                        </Button>

                    </Container.Item>
                </Container>
            </Container>
        </>
    )
}

export default General
