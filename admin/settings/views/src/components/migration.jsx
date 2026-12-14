import SettingsHeading from './settings-heading';
import React, { useState, useEffect } from 'react'
import apiFetch from "@wordpress/api-fetch"
import { Button, Container, Label, Checkbox } from '@bsf/force-ui'
import { toast } from 'sonner'
import { getNonce } from '../utils'
import { __, sprintf } from '@wordpress/i18n'
import { LoaderPinwheel, Languages, Globe } from "lucide-react"

const Migration = ({ data, setData }) => {
    const [migrationCompleted, setMigrationCompleted] = useState(data?.lmat_migration_completed || false)
    const [isDetecting, setIsDetecting] = useState(false)
    const [isMigrating, setIsMigrating] = useState(false)
    const [migrationData, setMigrationData] = useState(null)
    const [selectedPlugin, setSelectedPlugin] = useState(null) // 'polylang' or 'wpml'
    const [currentStep, setCurrentStep] = useState(1) // Wizard step shown: 1 detect, 2 review, 3 run.
    const [migrationOptions, setMigrationOptions] = useState({
        migrate_languages: true,
        migrate_translations: true,
        migrate_settings: true,
        migrate_strings: true
    })

    // Check migration status on component mount
    useEffect(() => {
        if (data?.lmat_migration_completed) {
            setMigrationCompleted(true)
        }
    }, [data])

    // Detect migration data for a specific plugin
    const detectMigration = async (plugin) => {
        setIsDetecting(true)
        setSelectedPlugin(plugin)
        try {
            const response = await apiFetch({
                path: `lmat/v1/settings/migration/${plugin}/detect`,
                method: 'GET',
                headers: {
                    'Content-Type': 'application/json',
                    'X-WP-Nonce': getNonce()
                }
            })

            const hasKey = plugin === 'polylang' ? 'has_polylang' : 'has_wpml'
            const pluginName = plugin === 'polylang' ? 'Polylang' : 'WPML'

            if (response[hasKey] === false) {
                toast.error(response.message || sprintf(__('No %s data found.', 'translate-words'), pluginName))
                setMigrationData(null)
            } else {
                setMigrationData(response)
                setCurrentStep(2)
                toast.success(sprintf(__('%s data detected successfully.', 'translate-words'), pluginName))
            }
        } catch (error) {
            const pluginName = plugin === 'polylang' ? 'Polylang' : 'WPML'
            toast.error(error?.message || sprintf(__('Failed to detect %s data.', 'translate-words'), pluginName))
            setMigrationData(null)
        } finally {
            setIsDetecting(false)
        }
    }

    // Back to step 1: clear the detected data so a plugin can be detected again.
    const goToDetectStep = () => {
        setMigrationData(null)
        setSelectedPlugin(null)
        setCurrentStep(1)
    }

    // Perform migration
    const performMigration = async () => {
        if (!selectedPlugin) {
            toast.error(__('Please select a plugin to migrate from.', 'translate-words'))
            return
        }

        setIsMigrating(true)
        try {
            const response = await apiFetch({
                path: `lmat/v1/settings/migration/${selectedPlugin}/migrate`,
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-WP-Nonce': getNonce()
                },
                body: JSON.stringify(migrationOptions)
            })

            if (response.success) {
                // Mark migration as completed
                await apiFetch({
                    path: 'lmat/v1/settings/migration-status',
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-WP-Nonce': getNonce()
                    },
                    body: JSON.stringify({ completed: true })
                })

                setMigrationCompleted(true)
                setData(prev => ({ ...prev, lmat_migration_completed: true }))
                toast.success(response.message || __('Migration completed successfully.', 'translate-words'))
            } else {
                toast.error(response.message || __('Migration failed.', 'translate-words'))
            }
        } catch (error) {
            toast.error(error?.message || __('Migration failed. Please try again.', 'translate-words'))
        } finally {
            setIsMigrating(false)
        }
    }

    // If migration is already completed, show message
    if (migrationCompleted) {
        return (
            <Container className='lmat-page-panel lmat-migration' cols="1" containerType='grid'>
                <SettingsHeading description={__('Migrate your existing multilingual plugin data—languages, translations, settings, and strings—without losing content.', 'translate-words')}>
                    <h1>{__('Migration to Linguator', 'translate-words')}</h1>
                </SettingsHeading>
                <Container.Item className='lmat-card'>
                    <div className="flex flex-col items-center justify-center py-12">
                        <div className="mb-4 text-center">
                            <svg className="mx-auto h-12 w-12 text-green-500" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path strokeLinecap="round" strokeLinejoin="round" strokeWidth={2} d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                            </svg>
                        </div>
                        <h2 className="text-2xl font-bold mb-2">{__('Migration Already Completed', 'translate-words')}</h2>
                        <p className="text-gray-600 text-center max-w-md">
                            {__('You have already completed the migration to Linguator. All your data has been successfully migrated.', 'translate-words')}
                        </p>
                    </div>
                </Container.Item>
            </Container>
        )
    }

    return (
        <Container className='lmat-page-panel lmat-migration' cols="1" containerType='grid'>
            <SettingsHeading description={__('Migrate your existing multilingual plugin data—languages, translations, settings, and strings—without losing content.', 'translate-words')}>
                <h1 className='font-bold mb-4'>{__('Migration to Linguator', 'translate-words')}</h1>
            </SettingsHeading>

            <Container.Item className='lmat-card lmat-migration-detect'>
            <ol className="lmat-migration-steps" aria-label={__('Migration progress', 'translate-words')}>
                {[
                    [__('Select & Detect', 'translate-words'), __('Check plugin data', 'translate-words')],
                    [__('Review Items', 'translate-words'), __('Confirm scope', 'translate-words')],
                    [__('Run Migration', 'translate-words'), __('Import safely', 'translate-words')],
                ].map(([label, caption], index) => {
                    const stepClass = currentStep - 1 === index ? 'is-current' : (currentStep - 1 > index ? 'is-done' : '')
                    return <li key={label} className={stepClass} aria-current={currentStep - 1 === index ? 'step' : undefined}><span>{index + 1}</span><div>{label}<small>{caption}</small></div></li>
                })}
            </ol>

                {currentStep === 1 && (
                    <div className="lmat-migration-panel">
                        <Label size='md' className='lmat-migration-step-title'>
                            {__('Step 1: Select Plugin and Detect Data', 'translate-words')}
                        </Label>
                        <p className="text-sm text-gray-600 mb-4">
                            {__('Choose the multilingual plugin you want to migrate from to scan your database for existing languages and translations.', 'translate-words')}
                        </p>
                        <div className="lmat-migration-choices">
                            <Button
                                onClick={() => detectMigration('polylang')}
                                disabled={isDetecting || isMigrating}
                                variant={selectedPlugin === 'polylang' ? "primary" : "outline"}
                                size="md"
                                icon={isDetecting && selectedPlugin === 'polylang' ? <LoaderPinwheel className="animate-spin" /> : null}
                            >
                                <span className='lmat-migration-choice-icon' aria-hidden='true'><Languages size={22} /></span><span className='lmat-migration-choice-copy'><strong>{isDetecting && selectedPlugin === 'polylang' ? __('Detecting...', 'translate-words') : __('Detect Polylang', 'translate-words')}</strong><span>{__('Scan for Polylang languages, post links, and string translations.', 'translate-words')}</span></span>
                            </Button>
                            <Button
                                onClick={() => detectMigration('wpml')}
                                disabled={isDetecting || isMigrating}
                                variant={selectedPlugin === 'wpml' ? "primary" : "outline"}
                                size="md"
                                icon={isDetecting && selectedPlugin === 'wpml' ? <LoaderPinwheel className="animate-spin" /> : null}
                            >
                                <span className='lmat-migration-choice-icon' aria-hidden='true'><Globe size={22} /></span><span className='lmat-migration-choice-copy'><strong>{isDetecting && selectedPlugin === 'wpml' ? __('Detecting...', 'translate-words') : __('Detect WPML', 'translate-words')}</strong><span>{__('Scan for WPML icl_translations tables, locales, and settings.', 'translate-words')}</span></span>
                            </Button>
                        </div>
                    </div>
                )}

                {currentStep === 2 && migrationData && (
                    <div className="lmat-migration-panel">
                        <Label size='md' className='lmat-migration-step-title'>
                            {__('Step 2: Select Migration Options', 'translate-words')}
                        </Label>
                        <p className="text-sm text-gray-600 mb-4">
                            {sprintf(__('Choose what data you want to migrate from %s. Unchecked items will not be migrated.', 'translate-words'), selectedPlugin === 'polylang' ? 'Polylang' : 'WPML')}
                        </p>
                        <div className="mb-4 p-4 bg-blue-50 rounded-lg">
                            <h3 className="font-semibold mb-2">
                                {selectedPlugin === 'polylang' ? __('Polylang Data Detected:', 'translate-words') : __('WPML Data Detected:', 'translate-words')}
                            </h3>
                            <ul className="list-disc list-inside space-y-1 text-sm">
                                {migrationData.languages_count > 0 && (
                                    <li>{sprintf(__('%d language(s) found', 'translate-words'), migrationData.languages_count)}</li>
                                )}
                                {migrationData.posts_count > 0 && (
                                    <li>{sprintf(__('%d post(s) with language assignments', 'translate-words'), migrationData.posts_count)}</li>
                                )}
                                {(migrationData.post_translations > 0 || migrationData.translations_count > 0) && (
                                    <li>{sprintf(__('%d translation group(s) found', 'translate-words'), migrationData.post_translations || migrationData.translations_count || 0)}</li>
                                )}
                                {migrationData.strings_count > 0 && (
                                    <li>{sprintf(__('%d string translation(s) found', 'translate-words'), migrationData.strings_count)}</li>
                                )}
                            </ul>
                        </div>
                        {!migrationOptions.migrate_languages && (
                            <div className="mb-4 p-3 bg-yellow-50 border border-yellow-200 rounded-lg">
                                <p className="text-sm text-yellow-800">
                                    <strong>{__('Note:', 'translate-words')}</strong> {__('If languages are not migrated, language assignments and translations will also be skipped, as they require languages to exist first.', 'translate-words')}
                                </p>
                            </div>
                        )}
                        <div className="space-y-3">
                            <Checkbox
                                label={{
                                    heading: __('Migrate Languages', 'translate-words'),
                                    description: sprintf(__('Import all languages configured in %s.', 'translate-words'), selectedPlugin === 'polylang' ? 'Polylang' : 'WPML')
                                }}
                                checked={migrationOptions.migrate_languages}
                                onChange={() => setMigrationOptions(prev => ({ ...prev, migrate_languages: !prev.migrate_languages }))}
                                size="sm"
                            />
                            <Checkbox
                                label={{
                                    heading: __('Migrate Translations', 'translate-words'),
                                    description: __('Import translation relationships between posts, pages, and terms.', 'translate-words')
                                }}
                                checked={migrationOptions.migrate_translations}
                                onChange={() => setMigrationOptions(prev => ({ ...prev, migrate_translations: !prev.migrate_translations }))}
                                size="sm"
                                disabled={!migrationOptions.migrate_languages}
                            />
                            <Checkbox
                                label={{
                                    heading: __('Migrate Settings', 'translate-words'),
                                    description: sprintf(__('Import %s settings (URL structure, post types, taxonomies, etc.).', 'translate-words'), selectedPlugin === 'polylang' ? 'Polylang' : 'WPML')
                                }}
                                checked={migrationOptions.migrate_settings}
                                onChange={() => setMigrationOptions(prev => ({ ...prev, migrate_settings: !prev.migrate_settings }))}
                                size="sm"
                            />
                            <Checkbox
                                label={{
                                    heading: __('Migrate Static Strings', 'translate-words'),
                                    description: sprintf(__('Import translated static strings from %s String Translation.', 'translate-words'), selectedPlugin === 'polylang' ? 'Polylang' : 'WPML')
                                }}
                                checked={migrationOptions.migrate_strings}
                                onChange={() => setMigrationOptions(prev => ({ ...prev, migrate_strings: !prev.migrate_strings }))}
                                size="sm"
                            />
                        </div>
                        <div className="lmat-migration-actions">
                            <Button variant="outline" size="md" onClick={goToDetectStep}>
                                {__('Back', 'translate-words')}
                            </Button>
                            <Button variant="primary" size="md" onClick={() => setCurrentStep(3)}>
                                {__('Next', 'translate-words')}
                            </Button>
                        </div>
                    </div>
                )}

                {currentStep === 3 && migrationData && (
                    <div className="lmat-migration-panel">
                        <Label size='md' className='lmat-migration-step-title'>
                            {__('Step 3: Start Migration', 'translate-words')}
                        </Label>
                        <p className="text-sm text-gray-600 mb-4">
                            {__('Click the button below to start the migration process. This may take a few minutes depending on the amount of data.', 'translate-words')}
                        </p>
                        <div className="lmat-migration-actions">
                            <Button variant="outline" size="md" onClick={() => setCurrentStep(2)} disabled={isMigrating}>
                                {__('Back', 'translate-words')}
                            </Button>
                            <Button
                                onClick={performMigration}
                                disabled={isMigrating || isDetecting}
                                variant="primary"
                                size="md"
                                icon={isMigrating ? <LoaderPinwheel className="animate-spin" /> : null}
                            >
                                {isMigrating ? __('Migrating...', 'translate-words') : __('Start Migration', 'translate-words')}
                            </Button>
                        </div>
                    </div>
                )}
            </Container.Item>
        </Container>
    )
}

export default Migration

