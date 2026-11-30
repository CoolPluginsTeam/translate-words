import {updateSourceContent, updateTargetContent, updateParentPostsInfo} from '../../redux-store/features/actions.js';
import { store } from '../../redux-store/store.js';
import { applyFilters } from '@wordpress/hooks';

const storeSourceString=(postId, uniqueKey, value, targetContent, storeDispatch)=>{
    storeDispatch(updateSourceContent({postId, uniqueKey, value}));
    storeDispatch(updateTargetContent({postId, uniqueKey, value: targetContent}));

    const previousParentPostsInfo=store.getState().parentPostsInfo[postId];
    
    const charactersCount=(previousParentPostsInfo?.charactersCount || 0) + value.length;
    const wordsCount=(previousParentPostsInfo?.wordsCount || 0) + (typeof value === 'string' ? value.split(/\s+/).filter(word => /[^\p{L}\p{N}]/.test(word)).length : 0);
    const stringsCount=(previousParentPostsInfo?.stringsCount || 0) + (typeof value === 'string' ? value.split(/(?<=[.!?]+)\s+/).length : 0);

    storeDispatch(updateParentPostsInfo({postId, data: {charactersCount, wordsCount, stringsCount}}));
}

/**
 * Filter: `lmat.bulkTranslation.sourceString`
 *
 * Lets an add-on change a source string before the bulk translator reads it, for example to wrap
 * glossary terms in no-translate tags. Only a string result is used.
 *
 * @param {string} value   Source string, after the HTML filter.
 * @param {Object} context { service, sourceLanguage, postId, key }.
 * @return {string}
 */
export const filterSourceString = (value, context = {}) => {
    if (typeof value !== 'string' || value === '') {
        return value;
    }

    const filtered = applyFilters('lmat.bulkTranslation.sourceString', value, context);

    return typeof filtered === 'string' ? filtered : value;
};

export default storeSourceString;
