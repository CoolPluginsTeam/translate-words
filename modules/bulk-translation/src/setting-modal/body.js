import SettingModalLanguages from "./languages.js";
import SettingModalEngines from "./engines.js";
import { applyFilters } from "@wordpress/hooks";

const SettingModalBody = (props) => {
    const { prefix } = props;

    /**
     * Filter: `lmat.bulkTranslation.settingsSections`
     *
     * Extra sections shown across the bulk translation popup, under the languages and providers, for example
     * options for posts that already have a translation. Each item is a React element with a key.
     *
     * @param {Array}  sections Elements.
     * @param {Object} context  { prefix, taxonomy } (taxonomy is '' on posts lists).
     */
    const extraSections = applyFilters('lmat.bulkTranslation.settingsSections', [], {
        prefix,
        taxonomy: window.lmatBulkTranslationGlobal?.taxonomy_page || '',
    });

    return (
        <div className={`${prefix}-setting-modal-body`}>
            <div className={`${prefix}-setup-layout`}>
                <SettingModalLanguages
                    prefix={prefix}
                    targetLanguages={props.targetLanguages}
                    selectedLanguages={props.selectedLanguages}
                    onLanguageChange={props.onLanguageChange}
                    onSelectAllLanguages={props.onSelectAllLanguages}
                    notice={props.languageNotice}
                    disabled={props.languagesDisabled}
                    disabledReason={props.languagesDisabledReason}
                />

                <div className={`${prefix}-setup-divider`} aria-hidden="true">
                    <span className={`${prefix}-setup-divider-arrow`}>&#8594;</span>
                </div>

                <SettingModalEngines
                    prefix={prefix}
                    activeProvider={props.activeProvider}
                    onSelectProvider={props.onSelectProvider}
                    errorModalHandler={props.errorModalHandler}
                    localAiModalError={props.localAiModalError}
                    edgeLocalAiModalError={props.edgeLocalAiModalError}
                />
            </div>
            {Array.isArray(extraSections) && extraSections.length > 0 && (
                <div className={`${prefix}-setting-modal-extra`}>{extraSections}</div>
            )}
        </div>
    );
}

export default SettingModalBody;
