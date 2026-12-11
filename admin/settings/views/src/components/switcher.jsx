import SettingsHeading from './settings-heading';
import React, { useState, useEffect } from 'react'
import { Button, Checkbox, Container, Input, Label, RadioButton, Switch } from '@bsf/force-ui'
import { LayoutGrid, PanelLeft, PanelsTopLeft } from 'lucide-react';
import { __ } from '@wordpress/i18n'
import apiFetch from "@wordpress/api-fetch"
import { getNonce } from '../utils'
import { toast } from 'sonner'
import { languageSwitcherOptions } from '../utils'

const Switcher = ({ data, setData }) => {

     const [selectedLanguageSwitchers, setSelectedLanguageSwitchers] = React.useState(data.lmat_language_switcher_options || ['default']);
     const [handleButtonDisabled, setHandleButtonDisabled] = React.useState(true);
     const [isSaving, setIsSaving] = React.useState(false);

     const arraysEqualIgnoreOrder = (arr1, arr2) => {
        if (arr1.length !== arr2.length) return false;

        const set1 = new Set(arr1);
        const set2 = new Set(arr2);

        return set1.size === set2.size && 
               [...set1].every(val => set2.has(val));
    };

    // Check for changes and update button state
    useEffect(() => {
        const hasChanges = !arraysEqualIgnoreOrder(selectedLanguageSwitchers, data.lmat_language_switcher_options || ['default']);
        setHandleButtonDisabled(!hasChanges);
    }, [selectedLanguageSwitchers, data.lmat_language_switcher_options]);

    //Handle Checkboxes of Language Switcher
    const handleLanguageSwitcherChange = (switcher) => {
        setSelectedLanguageSwitchers(prev => {
            if (prev.includes(switcher)) {
                return prev.filter(item => item !== switcher);
            } else {
                return [...prev, switcher];
            }
        });
    };
    function SaveSettings() {
        try {
            if (isSaving) return;
            setIsSaving(true);
            const apiBody = {
                lmat_language_switcher_options: selectedLanguageSwitchers,
            }

            const response = apiFetch({
                path: 'lmat/v1/settings',
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-WP-Nonce': getNonce(),
                },
                body: JSON.stringify(apiBody),
            })
                .then((response) => {
                    setData((prev) => ({ ...prev, ...response }))
                    setHandleButtonDisabled(true)
                })
                .catch((error) => {
                    if (error?.message) {
                        throw new Error(error.message)
                    }
                    throw new Error(__("Something went wrong", 'translate-words'))
                })
                .finally(() => {
                    setIsSaving(false)
                })

            toast.promise(response, {
                loading: __('Saving Settings', 'translate-words'),
                success: __('Settings Saved', 'translate-words'),
                error: (error) => error.message,
            })
        } catch (error) {
            setIsSaving(false);
            toast.error(error.message || __("Something went wrong", "translate-words"));
        }
    }

    return (
        <Container className='lmat-page-panel lmat-switcher' cols="1" containerType='grid'>
            <SettingsHeading description={__('Enable classic widget areas or Gutenberg block-based language switchers for your WordPress theme.', 'translate-words')}>

                    <h1 className='font-bold'>{__('Language Switcher Widget Configuration', 'translate-words')}</h1>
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
            <Container.Item className='lmat-card lmat-widget-card'>
                <div className="lmat-icon-copy"><Label size='md' className='font-bold flex items-center gap-2'>
                    <LayoutGrid className="flex-shrink-0 size-5 text-icon-secondary" />
                    {__('Widget Types', 'translate-words')}
                </Label>
                <Label variant='help'>
                    {__('Enable one or both switcher formats to match how your theme manages navigation and sidebars.', 'translate-words')}
                </Label></div>
                <div className='flex flex-col gap-2' style={{ marginTop: "20px" }}>
                    {
                        languageSwitcherOptions.map((switcher, index) => (
                            <div key={index} className={`lmat-widget-option ${selectedLanguageSwitchers.includes(switcher.value) ? 'is-selected' : ''}`}>
                                <div className='switcher p-6 rounded-lg'>
                                    <Container.Item className='lmat-widget-copy'>
                                        <span className='lmat-widget-icon' aria-hidden='true'>{index === 0 ? <PanelLeft size={18} /> : <PanelsTopLeft size={18} />}</span>
                                        <h3 className='flex items-center gap-2'>
                                            {__(switcher.label, 'translate-words')}
                                            {selectedLanguageSwitchers.includes(switcher.value) && <span className='lmat-active-badge'>{__('Active', 'translate-words')}</span>}
                                        </h3>
                                        <p>
                                            {__(switcher.subheading, 'translate-words')}
                                        </p>
                                    </Container.Item>
                                    <Container.Item className='flex items-center justify-end' >
                                        <Switch
                                            aria-label={`Switch for ${switcher.label}`}
                                        id={`lmat_language_switcher_${switcher.value}`}
                                        onChange={() => handleLanguageSwitcherChange(switcher.value)}
                                        size="sm"
                                        value={selectedLanguageSwitchers.includes(switcher.value)}
                                        />
                                    </Container.Item>
                                </div>
                            </div>
                        ))
                    }
                </div>
            </Container.Item>
            <hr className="w-full border-b-0 border-x-0 border-t border-solid border-t-border-subtle" />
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
    )
}

export default Switcher;
