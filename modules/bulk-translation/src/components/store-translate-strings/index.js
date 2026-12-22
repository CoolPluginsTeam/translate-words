import {updateTranslatedContent} from '../../redux-store/features/actions.js';
import { store } from '../../redux-store/store.js';
import updateTranslationCount from '../update-translation-count/index.js';
import normalizeBulkTranslationEscapes from '../../utils/normalize-bulk-translation-escapes.js';

const storeTranslateString=(postId, uniqueKey, key, value, provider, lang, storeDispatch)=>{
    // A reused translation stays (the browser translators still translate every string of the table).
    if (store.getState().reusedStrings?.[postId]?.[lang]?.[uniqueKey]) {
        return;
    }

    updateTranslationCount({postId, key: uniqueKey, lang, storeDispatch});
    const normalized = typeof value === 'string' ? normalizeBulkTranslationEscapes(value) : value;
    storeDispatch(updateTranslatedContent({postId, uniqueKey, key, provider, value: normalized}));
}

export default storeTranslateString;
