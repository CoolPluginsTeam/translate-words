import React, { useState, useEffect, useRef } from 'react'
import { Button, Checkbox, Container, Input, Label, RadioButton, Badge, Switch } from '@bsf/force-ui'
import { Languages, Link } from 'lucide-react';
import { RiDraftLine } from "react-icons/ri";
import { __, sprintf } from '@wordpress/i18n'
import apiFetch from "@wordpress/api-fetch"
import { getNonce } from '../utils'
import { toast } from 'sonner'
import { applyFilters } from '@wordpress/hooks'
import ApiKey from './api-key';
import ProviderList from './provider-list.jsx';
import { hasDirtyPanels, saveDirtyPanels, subscribePanelChanges } from './external-provider-panel.jsx';

/**
 * Filter: `lmat.settings.translation.extraFields`
 *
 * Lets an add-on add fields to the Translation tab. Each field is
 * `{ key, render({ value, onChange, data }), normalize?(value) }`; it is shown, and saved under its key, only
 * when the settings response holds that key.
 *
 * @param {Object} data Settings data.
 * @return {Array}
 */
const getExtraFields = (data) => {
    const fields = applyFilters('lmat.settings.translation.extraFields', []);

    return (Array.isArray(fields) ? fields : []).filter(
        (field) => field && field.key && 'function' === typeof field.render && data?.[field.key] !== undefined
    );
};

const normalizeExtraValue = (field, value) => ('function' === typeof field.normalize ? field.normalize(value) : value);

const getExtraValues = (fields, data) => fields.reduce((values, field) => {
    values[field.key] = normalizeExtraValue(field, data?.[field.key]);
    return values;
}, {});

// Linguator Pro settings shown locked on this tab while Pro does not provide them: a text box, or a switch.
const PRO_LOCKED_FIELDS = [
    {
        key: 'ai_context_prompt',
        title: __('Translation Context', 'translate-words'),
        description: __('Describe your site so AI translations match its purpose, audience, tone and wording. It is added to every AI translation request.', 'translate-words'),
        placeholder: __('For example: A family-run bakery in Lyon. Friendly, informal tone; address readers as "you". Keep product names such as "Pain de Campagne" untranslated.', 'translate-words'),
    },
    {
        key: 'retranslation_enabled',
        type: 'switch',
        title: __('Retranslation', 'translate-words'),
        description: __('Flag translations whose source changed, and translate only what changed again. Text that did not change keeps its earlier translation.', 'translate-words'),
    },
];

// Linguator Pro pricing page, linked from a locked Pro setting.
const getProFieldUrl = (fieldKey) => `https://linguator.com/pricing/?utm_source=twlmat_plugin&utm_medium=inside&utm_campaign=get_pro&utm_content=settings_${fieldKey}`;

const TranslationConfig = ({ data, setData }) => {

    const aiTranslation = data?.ai_translation_configuration; //store the media option
    const provider = aiTranslation?.provider;
    const browserType = (() => {
        let type = 'Other';
        if (navigator && navigator.userAgentData && navigator.userAgentData.brands) {
            // Edge is Chromium-based, so its brands list holds both "Microsoft Edge" and
            // "Google Chrome"; check Edge first so it is not mistaken for Chrome.
            const brands = navigator.userAgentData.brands;
            if (brands.some(data => data.brand === 'Microsoft Edge')) {
                type = 'Edge';
            } else if (brands.some(data => data.brand === 'Google Chrome')) {
                type = 'Chrome';
            }
        } else {
            if (navigator.userAgent && navigator.userAgent.includes('Edg')) {
                type = 'Edge';
            } else if (window.hasOwnProperty('chrome')) {
                type = 'Chrome';
            }
        }
        return type;
    })();

    const allowedProviders = Array.isArray(window?.lmat_settings?.allowed_providers)
        ? window.lmat_settings.allowed_providers
        : ['chrome_local_ai', 'google'];
    const wpAiClientAvailable = allowedProviders.includes('gemini');
    const [googleMachineTranslation, setGoogleMachineTranslation] = useState(provider?.google)
    const [chromeLocalAITranslation, setChromeLocalAITranslation] = useState(provider?.chrome_local_ai)
    const [edgeLocalAITranslation, setEdgeLocalAITranslation] = useState(provider?.edge_local_ai)
    const [geminiTranslation, setGeminiTranslation] = useState(Boolean(provider?.gemini) && wpAiClientAvailable)
    // Providers added by other plugins (for example from an add-on).
    const externalProviders = (window?.lmat_settings?.external_providers && typeof window.lmat_settings.external_providers === 'object')
        ? window.lmat_settings.external_providers
        : {}
    const externalKeys = Object.keys(externalProviders)
    const savedExternal = () => externalKeys.reduce((acc, key) => ({ ...acc, [key]: Boolean(provider?.[key]) }), {})
    const [externalEnabled, setExternalEnabled] = useState(savedExternal)
    const [externalConfigured, setExternalConfigured] = useState(
        () => externalKeys.reduce((acc, key) => ({ ...acc, [key]: Boolean(externalProviders[key]?.configured) }), {})
    )
    const setExternal = (key) => (value) => setExternalEnabled((prev) => ({ ...prev, [key]: Boolean(value) }))
    const externalChanged = () => externalKeys.some((key) => externalEnabled[key] !== Boolean(provider?.[key]))
    // Provider the translation popups pre-select. Older installs have no saved value, which means Google.
    // A default that is switched off cannot be pre-selected, so it counts as no default.
    const savedDefaultSetting = aiTranslation?.default_provider ?? 'google'
    const savedDefaultProvider = (savedDefaultSetting && provider?.[savedDefaultSetting]) ? savedDefaultSetting : ''
    const [defaultProvider, setDefaultProvider] = useState(savedDefaultProvider)
    const geminiConfigured = Boolean(data?.api_keys_configuration?.keys?.gemini)
    const [lastUpdatedValue, setLastUpdatedValue] = useState({ googleMachineTranslation, chromeLocalAITranslation, edgeLocalAITranslation, geminiTranslation, defaultProvider })
    const [bulkTranslationPostStatus, setBulkTranslationPostStatus] = useState(aiTranslation?.bulk_translation_post_status || 'draft')
    const [slugTranslationOption, setSlugTranslationOption] = useState(aiTranslation?.slug_translation_option || 'title_translate')
    const [handleButtonDisabled, setHandleButtonDisabled] = useState(true)
    const [isSaving, setIsSaving] = useState(false)
    const [apiKeyDirty, setApiKeyDirty] = useState(false)
    const geminiApiKeyRef = useRef(null)
    // Whether an external provider's panel (such as an API key) has unsaved changes.
    const [panelsDirty, setPanelsDirty] = useState(false)
    // Add-on fields (see getExtraFields).
    const extraFields = getExtraFields(data)
    const savedExtraValues = JSON.stringify(getExtraValues(extraFields, data))
    const [extraValues, setExtraValues] = useState(() => getExtraValues(extraFields, data))

    // Takes the saved values again after a save.
    useEffect(() => {
        setExtraValues(JSON.parse(savedExtraValues))
    }, [savedExtraValues])

    useEffect(() => {
        if (!geminiTranslation) {
            setApiKeyDirty(false)
        }
    }, [geminiTranslation])

    useEffect(() => {
        const update = () => setPanelsDirty(hasDirtyPanels(externalKeys))
        update()
        return subscribePanelChanges(update)
    }, [externalKeys.join(',')])

    const extraChanged = () => JSON.stringify(
        extraFields.reduce((values, field) => ({ ...values, [field.key]: normalizeExtraValue(field, extraValues[field.key]) }), {})
    ) !== savedExtraValues

    const hasChanges = () => {
        return googleMachineTranslation !== provider?.google ||
            chromeLocalAITranslation !== provider?.chrome_local_ai ||
            edgeLocalAITranslation !== provider?.edge_local_ai ||
            geminiTranslation !== (Boolean(provider?.gemini) && wpAiClientAvailable) ||
            externalChanged() ||
            defaultProvider !== savedDefaultProvider ||
            bulkTranslationPostStatus !== (aiTranslation?.bulk_translation_post_status || 'draft') ||
            slugTranslationOption !== (aiTranslation?.slug_translation_option || 'title_translate') ||
            extraChanged();
    };

    useEffect(() => {
        const geminiSectionOpen = wpAiClientAvailable && geminiTranslation
        setHandleButtonDisabled(!hasChanges() && !(geminiSectionOpen && apiKeyDirty) && !panelsDirty)
    }, [chromeLocalAITranslation, edgeLocalAITranslation, googleMachineTranslation, geminiTranslation, externalEnabled, defaultProvider, bulkTranslationPostStatus, slugTranslationOption, wpAiClientAvailable, apiKeyDirty, panelsDirty, extraValues, savedExtraValues])

    const providerStates = {
        google: [googleMachineTranslation, setGoogleMachineTranslation],
        chrome_local_ai: [chromeLocalAITranslation, setChromeLocalAITranslation],
        edge_local_ai: [edgeLocalAITranslation, setEdgeLocalAITranslation],
        gemini: [geminiTranslation, setGeminiTranslation],
        ...externalKeys.reduce((acc, key) => ({ ...acc, [key]: [externalEnabled[key], setExternal(key)] }), {}),
    }

    // The default provider has to stay enabled, so picking one switches it on.
    const handleDefaultProviderChange = (providerKey) => {
        setDefaultProvider(providerKey)
        providerStates[providerKey]?.[1](true)
    }

    //Save Setting Function 
    async function SaveSettings() {
        try {
            if (isSaving) return
            setIsSaving(true)
            let apiBody;
            const apiKeyPayload =
                wpAiClientAvailable && geminiTranslation && geminiApiKeyRef.current?.getPendingPayload
                    ? geminiApiKeyRef.current.getPendingPayload()
                    : null;

            // Require Gemini API key when enabling Gemini.
            if (wpAiClientAvailable && geminiTranslation) {
                const pendingGeminiKey = (apiKeyPayload?.keys?.gemini || '').toString().trim()
                const hasConfiguredGeminiKey = Boolean(geminiApiKeyRef.current?.hasConfiguredKey?.('gemini'))
                if (!hasConfiguredGeminiKey && pendingGeminiKey === '') {
                    throw new Error(__('Please add a Gemini API key to continue.', 'translate-words'))
                }
            }

            // An enabled external provider that needs setup (such as an API key) cannot be saved without it.
            for (const key of externalKeys) {
                const setupMessage = (externalProviders[key]?.setup_required_message || '').toString().trim()
                if (externalEnabled[key] && '' !== setupMessage && !externalConfigured[key] && !hasDirtyPanels([key])) {
                    throw new Error(setupMessage)
                }
            }

            apiBody = {
                ai_translation_configuration: {
                    provider: {
                        google: googleMachineTranslation,
                        chrome_local_ai: chromeLocalAITranslation,
                        edge_local_ai: edgeLocalAITranslation,
                        ...(wpAiClientAvailable ? {
                            gemini: geminiTranslation,
                        } : {}),
                        ...externalEnabled,
                    },
                    default_provider: defaultProvider,
                    bulk_translation_post_status: bulkTranslationPostStatus,
                    slug_translation_option: slugTranslationOption
                }
            }
            if (apiKeyPayload?.keys) {
                apiBody.keys = apiKeyPayload.keys
            }
            if (apiKeyPayload?.models) {
                apiBody.models = apiKeyPayload.models
            }
            extraFields.forEach((field) => {
                apiBody[field.key] = normalizeExtraValue(field, extraValues[field.key])
            })

            setLastUpdatedValue({ googleMachineTranslation, chromeLocalAITranslation, edgeLocalAITranslation, geminiTranslation, externalEnabled, defaultProvider, bulkTranslationPostStatus, slugTranslationOption })
            if (aiTranslation && (
                JSON.stringify(lastUpdatedValue.externalEnabled || {}) !== JSON.stringify(externalEnabled) ||
                lastUpdatedValue.googleMachineTranslation !== googleMachineTranslation ||
                lastUpdatedValue.chromeLocalAITranslation !== chromeLocalAITranslation ||
                lastUpdatedValue.edgeLocalAITranslation !== edgeLocalAITranslation ||
                (wpAiClientAvailable && lastUpdatedValue.geminiTranslation !== geminiTranslation) ||
                lastUpdatedValue.defaultProvider !== defaultProvider ||
                lastUpdatedValue.bulkTranslationPostStatus !== bulkTranslationPostStatus ||
                lastUpdatedValue.slugTranslationOption !== slugTranslationOption
            )) {
                setData(prev => ({
                    ...prev,
                    ...apiBody
                }))
            }
            // Panels of enabled external providers save their own fields first.
            const enabledExternalKeys = externalKeys.filter((key) => externalEnabled[key])
            //API Call (single settings request includes Gemini keys/models when present)
            const response = saveDirtyPanels(enabledExternalKeys)
                .then(() => apiFetch({
                    path: 'lmat/v1/settings',
                    method: 'POST',
                    'headers': {
                        'Content-Type': 'application/json',
                        'X-WP-Nonce': getNonce()
                    },
                    body: JSON.stringify(apiBody)
                }))
                .then((settingsResponse) => {
                    setData(prev => ({ ...prev, ...settingsResponse }))
                    if (apiKeyPayload && geminiApiKeyRef.current?.syncAfterParentSave) {
                        geminiApiKeyRef.current.syncAfterParentSave({
                            keys: apiBody.keys,
                            models: apiBody.models,
                        }, settingsResponse)
                        setApiKeyDirty(false)
                    }
                    return settingsResponse
                })
                .catch(error => {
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
                // Avoid double notifications: toast.promise already shows the error message.
                .catch(() => { })
                .finally(() => {
                    setIsSaving(false)
                })

        } catch (error) {
            setIsSaving(false)
            // Handle domain validation errors
            if (error.message.includes(__("Linguator was unable to access", "translate-words"))) {
                toast.error(error.message);
            } else {
                toast.error(error.message || __("Something went wrong", "translate-words"));
            }
        }
    }

    const postStatusOptions = [
        {
            heading: __('Published', 'translate-words'),
            value: 'publish'
        },
        {
            heading: __('Draft', 'translate-words'),
            value: 'draft'
        }
    ]

    const slugTranslationOptions = [
        {
            heading: __('Use Translated Title', 'translate-words'),
            value: 'title_translate'
        },
        {
            heading: __('Translate Original Slug', 'translate-words'),
            value: 'slug_translate'
        },
        {
            heading: __('Keep Original Slug', 'translate-words'),
            value: 'slug_keep'
        }
    ]

    return (
        <Container className='bg-white p-10 rounded-lg' cols="1" containerType='grid'>
            <Container className='flex items-center'>
                <Container.Item className='flex flex-wrap items-center w-full justify-between px-4 gap-6'>
                    <h1 className='font-bold'>{__('Translation Settings', 'translate-words')}</h1>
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
            <hr className="w-full border-b-0 border-x-0 border-t border-solid border-t-border-subtle" />
            <Container.Item className='p-6 rounded-lg' style={{ border: "1px solid #e5e7eb" }}>
                <Label size='md' className='font-bold flex items-center gap-2'>
                    <Languages className="flex-shrink-0 size-5 text-icon-secondary" />
                    {__('Service Provider', 'translate-words')}
                </Label>
                <Label variant='help'>
                    {__('Select at least one translation service provider below. You can enable multiple providers and choose the one that best fits your needs.', 'translate-words')}
                </Label>
                <ProviderList
                    browserType={browserType}
                    defaultProvider={defaultProvider}
                    providers={{
                        google: { enabled: googleMachineTranslation, setEnabled: setGoogleMachineTranslation },
                        chrome_local_ai: { enabled: chromeLocalAITranslation, setEnabled: setChromeLocalAITranslation },
                        edge_local_ai: { enabled: edgeLocalAITranslation, setEnabled: setEdgeLocalAITranslation },
                        gemini: { enabled: geminiTranslation, setEnabled: setGeminiTranslation },
                        ...externalKeys.reduce((acc, key) => ({ ...acc, [key]: { enabled: externalEnabled[key], setEnabled: setExternal(key) } }), {}),
                    }}
                    geminiAvailable={wpAiClientAvailable}
                    geminiConfigured={geminiConfigured}
                    externalProviders={externalProviders}
                    externalConfigured={externalConfigured}
                    onExternalStatus={(key, configured) => setExternalConfigured((prev) => (prev[key] === configured ? prev : { ...prev, [key]: configured }))}
                    onDefaultChange={handleDefaultProviderChange}
                    geminiExtra={(
                        <div className="pt-0">
                            <ApiKey
                                ref={geminiApiKeyRef}
                                data={data}
                                setData={setData}
                                embedded
                                onPendingChange={setApiKeyDirty}
                            />
                        </div>
                    )}
                />
            </Container.Item>
            <hr className="w-full border-b-0 border-x-0 border-t border-solid border-t-border-subtle" />
            <Container.Item>
                <Label size='md' className='font-bold flex items-center gap-2'>
                    <RiDraftLine className="flex-shrink-0 size-5 text-icon-secondary" />
                    {__('Bulk Translation – Default Post and Page Status', 'translate-words')}
                </Label>
                <Label variant='help'>
                    {__('This is the default post and page status for bulk translation.', 'translate-words')}
                </Label>
                <div style={{ marginTop: "20px" }}>
                    <RadioButton.Group className="flex flex-col sm:flex-row gap-4 flex-wrap">
                        {postStatusOptions.map((postStatus, index) => (
                            <RadioButton.Button
                                badgeItem={<Badge className="mr-2" size="sm" type="rounded" variant="green" />}
                                label={{
                                    heading: postStatus.heading,
                                }}
                                reversePosition={true}
                                value={postStatus.value}
                                key={index}
                                checked={bulkTranslationPostStatus === postStatus.value}
                                onChange={() => {
                                    setBulkTranslationPostStatus(postStatus.value);
                                }}
                            />

                        ))}
                    </RadioButton.Group>
                </div>
            </Container.Item>
            <hr className="w-full border-b-0 border-x-0 border-t border-solid border-t-border-subtle" />
            <Container.Item>
                <Label size='md' className='font-bold flex items-center gap-2'>
                    <Link className="flex-shrink-0 size-5 text-icon-secondary" />
                    {__('Slug Translation Settings', 'translate-words')}
                </Label>
                <Label variant='help'>{__('Choose how post slugs (URLs) are generated when content is translated.', 'translate-words')}</Label>
                <div style={{ marginTop: "20px" }}>
                    <RadioButton.Group className="flex flex-col sm:flex-row gap-4 flex-wrap">
                        {slugTranslationOptions.map((slugOption, index) => (
                            <RadioButton.Button
                                badgeItem={<Badge className="mr-2" size="sm" type="rounded" variant="green" />}
                                label={{
                                    heading: slugOption.heading,
                                }}
                                reversePosition={true}
                                value={slugOption.value}
                                key={index}
                                checked={slugTranslationOption === slugOption.value}
                                onChange={() => {
                                    setSlugTranslationOption(slugOption.value)
                                }}
                            />
                        ))}

                    </RadioButton.Group>
                </div>
            </Container.Item>
            <hr className="w-full border-b-0 border-x-0 border-t border-solid border-t-border-subtle" />
            {extraFields.map((field) => (
                <React.Fragment key={field.key}>
                    <Container.Item>
                        {field.render({
                            value: extraValues[field.key],
                            onChange: (value) => setExtraValues(prev => ({ ...prev, [field.key]: value })),
                            data,
                        })}
                    </Container.Item>
                    <hr className="w-full border-b-0 border-x-0 border-t border-solid border-t-border-subtle" />
                </React.Fragment>
            ))}
            {/* Linguator Pro settings, locked while Pro does not provide them. */}
            {PRO_LOCKED_FIELDS
                .filter((locked) => !extraFields.some((field) => field.key === locked.key))
                .map((locked) => {
                    // The License tab while Pro is installed without an active license, otherwise the Pro page.
                    const proUrl = window?.lmat_settings?.pro_license_url || getProFieldUrl(locked.key);
                    return (
                        <React.Fragment key={locked.key}>
                            <Container.Item>
                                <Label size='md' className='font-bold flex items-center gap-2'>
                                    {locked.title}
                                    <a href={proUrl} target='_blank' rel='noopener noreferrer' className='no-underline'>
                                        <Badge label={__('Pro', 'translate-words')} size="xs" variant="blue" />
                                    </a>
                                </Label>
                                <Label variant='help'>{locked.description}</Label>
                                <div style={{ marginTop: "20px" }}>
                                    {'switch' === locked.type ? (
                                        <Switch
                                            aria-label={sprintf(
                                                /* translators: %s: setting name */
                                                __('%s (available in Linguator Pro)', 'translate-words'),
                                                locked.title
                                            )}
                                            id={`lmat-pro-${locked.key}`}
                                            disabled
                                            size="sm"
                                            value={false}
                                        />
                                    ) : (
                                    <textarea
                                        aria-label={sprintf(
                                            /* translators: %s: setting name */
                                            __('%s (available in Linguator Pro)', 'translate-words'),
                                            locked.title
                                        )}
                                        className='w-full font-normal placeholder-text-tertiary outline outline-1 outline-border-disabled bg-field-background-disabled cursor-not-allowed text-text-disabled border-none p-3.5 py-2.5 rounded-md text-sm'
                                        rows={5}
                                        placeholder={locked.placeholder}
                                        disabled
                                    />
                                    )}
                                </div>
                            </Container.Item>
                            <hr className="w-full border-b-0 border-x-0 border-t border-solid border-t-border-subtle" />
                        </React.Fragment>
                    );
                })}
            <Container className='flex items-center justify-end'>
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
    )
}

export default TranslationConfig;