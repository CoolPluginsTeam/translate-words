import SettingModal from "./popup-setting-modal/index.js";
import "./global-store/index.js";
import { useEffect, useState } from "react";
import GutenbergPostFetch from "./fetch-post/gutenberg/index.js";
import UpdateGutenbergPage from "./create-translated-post/gutenberg/index.js";
import ClassicPostFetch from "./fetch-post/classic/index.js";
import UpdateClassicPage from "./create-translated-post/classic/index.js";
import Notice from "./component/notice/index.js";
import { select, dispatch } from "@wordpress/data";
import { sprintf, __ } from "@wordpress/i18n";
import { applyFilters } from "@wordpress/hooks";

// Elementor post fetch and update page
import ElementorPostFetch from "./fetch-post/elementor/index.js";
import ElementorUpdatePage from "./create-translated-post/elementor/index.js";

// WPBakery post fetch and update page
import WPBakeryPostFetch from "./fetch-post/wpbakery/index.js";
import updateWPBakeryPage from "./create-translated-post/wpbakery/index.js";

import ReactDOM from "react-dom/client";
import MetaFieldsFetch from "./fetch-post/meta-fields/index.js";

import "./index.scss";

const editorType = window.lmatPageTranslationGlobal.editor_type;

/**
 * Whether the app runs on an existing post (see the `lmat_page_translation_context` PHP filter).
 *
 * @returns {boolean}
 */
const isExistingPostTranslation = () => Boolean(window.lmatPageTranslationGlobal.retranslate);

const init = () => {
  let lmatModals = new Array();
  const lmatSettingModalWrp =
    '<!-- The Modal --><div id="lmat-page-translation-setting-modal"></div>';
  const lmatStringModalWrp =
    '<div id="lmat_page_translation_strings_model" class="modal lmat_page_translation_custom_model"></div>';

  lmatModals.push(lmatSettingModalWrp, lmatStringModalWrp);

  lmatModals.forEach((modal) => {
    document.body.insertAdjacentHTML("beforeend", modal);
  });
};

const StringModalBodyNotice = () => {
  const notices = [];

  const postMetaSync = lmatPageTranslationGlobal.postMetaSync === "true";

  if (postMetaSync) {
    notices.push({
      className:
        "lmat-page-translation-notice lmat-page-translation-notice-error",
      message: (
        <p>
          {__(
            "For accurate custom field translations, please disable the Custom Fields synchronization in ",
            "translate-words"
          )}
          <a
            href={`${lmatPageTranslationGlobal.admin_url}admin.php?page=lmat_settings`}
            target="_blank"
            rel="noopener noreferrer"
          >
            {__("Linguator settings", "translate-words")}
          </a>
          {__(
            ". This may affect linked posts or pages.",
            "translate-words"
          )}
        </p>
      ),
    });
  }

  if (editorType === "gutenberg") {
    const blockRules = select(
      "block-lmatPageTranslation/translate"
    ).getBlockRules();

    if (
      !blockRules.LmatBlockParseRules ||
      Object.keys(blockRules.LmatBlockParseRules).length === 0
    ) {
      notices.push({
        className:
          "lmat-page-translation-notice lmat-page-translation-notice-error",
        message: (
          <p>
            {__(
              "No block rules were found. The block translation rules could not be loaded, possibly because the request was blocked by your server settings. Please check your server configuration to resolve this issue.",
              "translate-words"
            )}
          </p>
        ),
      });
    }
  }

  if (editorType === "classic") {
    const blockCommentTag =
      lmatPageTranslationGlobal.blockCommentTag === "true";

    if (blockCommentTag) {
      notices.push({
        className:
          "lmat-page-translation-notice lmat-page-translation-notice-error",
        message: (
          <p>
            {__(
              "This page may contain Gutenberg block content. After the translation, please review the updated content before finalizing the page update.",
              "translate-words"
            )}
          </p>
        ),
      });
    }
  }

  if (editorType === "wpbakery") {
    notices.push({
      className:
        "lmat-page-translation-notice lmat-page-translation-notice-info",
      message: (
        <p>
          {__(
            "WPBakery Page Builder content will be translated. Please save the page after translation to apply changes.",
            "translate-words"
          )}
        </p>
      ),
    });
  }

  /**
   * Filter: `lmat.pageTranslation.modalNotices`
   *
   * Adds notices at the top of the strings popup.
   *
   * @param {Array<{className: string, message: string|Object}>} notices Notices; message is text or a React element.
   * @param {Object} context { editorType, sourceLang, targetLang, retranslate }.
   */
  const extraNotices = applyFilters("lmat.pageTranslation.modalNotices", [], {
    editorType,
    sourceLang: lmatPageTranslationGlobal.source_lang,
    targetLang: lmatPageTranslationGlobal.target_lang,
    retranslate: lmatPageTranslationGlobal.retranslate || null,
  });
  if (Array.isArray(extraNotices)) {
    extraNotices.forEach((notice) => {
      if (notice && notice.message) {
        notices.push({
          className: notice.className || "lmat-page-translation-notice lmat-page-translation-notice-info",
          message: "string" === typeof notice.message ? <p>{notice.message}</p> : notice.message,
        });
      }
    });
  }

  const noticeLength = notices.length;

  if (notices.length > 0) {
    return notices.map((notice, index) => (
      <Notice
        className={notice.className}
        key={index}
        lastNotice={index === noticeLength - 1}
      >
        {notice.message}
      </Notice>
    ));
  }

  return;
};

const App = () => {
  const [pageTranslate, setPageTranslate] = useState(false);
  const targetLang = window.lmatPageTranslationGlobal.target_lang;
  const postId = window.lmatPageTranslationGlobal.parent_post_id;
  const currentPostId = window.lmatPageTranslationGlobal.current_post_id;
  const postType = window.lmatPageTranslationGlobal.post_type;
  let translatePost, fetchPost, translateWrpSelector;
  const sourceLang = window.lmatPageTranslationGlobal.source_lang;
  // Elementor post fetch and update page
  if (editorType === "elementor") {
    translateWrpSelector =
      'button.lmat-page-translation-button[name="lmat_page_translation_meta_box_translate"]';
    translatePost = ElementorUpdatePage;
    fetchPost = ElementorPostFetch;
  } else if (editorType === "gutenberg") {
    translateWrpSelector =
      'input#lmat-page-translation-button[name="lmat_page_translation_meta_box_translate"]';
    translatePost = UpdateGutenbergPage;
    fetchPost = GutenbergPostFetch;
  } else if (editorType === "classic") {
    translateWrpSelector =
      'button#lmat-page-translation-button[name="lmat_page_translation_meta_box_translate"]';
    translatePost = UpdateClassicPage;
    fetchPost = ClassicPostFetch;
  } else if (editorType === "wpbakery") {
    translateWrpSelector =
      'button#lmat-page-translation-button[name="lmat_page_translation_meta_box_translate"]';
    translatePost = updateWPBakeryPage;
    fetchPost = WPBakeryPostFetch;
  }

  const [postDataFetchStatus, setPostDataFetchStatus] = useState(false);
  const [loading, setLoading] = useState(true);

  const fetchPostData = async (data) => {
    // Hold back "fetch done" until the strings are filtered, so no provider starts on the full list.
    let fetchStatus = null;
    const fetchData = {
      ...data,
      updatePostDataFetch: (status) => {
        fetchStatus = status;
      },
    };

    await MetaFieldsFetch(fetchData);
    await fetchPost(fetchData);

    const filterResult = await filterSourceStrings();

    const allEntries = wp.data
      .select("block-lmatPageTranslation/translate")
      .getTranslationEntries();

    let totalStringCount = 0;
    let totalCharacterCount = 0;
    let totalWordCount = 0;

    allEntries.map((entries) => {
      const source = entries.source ? entries.source : "";
      const stringCount = source.split(/(?<=[.!?]+)\s+/).length;
      const wordCount = source
        .trim()
        .split(/\s+/)
        .filter((word) => /[^\p{L}\p{N}]/.test(word)).length;
      const characterCount = source.length;

      totalStringCount += stringCount;
      totalCharacterCount += characterCount;
      totalWordCount += wordCount;
    });

    wp.data
      .dispatch("block-lmatPageTranslation/translate")
      .translationInfo({
        sourceStringCount: totalStringCount,
        sourceWordCount: totalWordCount,
        sourceCharacterCount: totalCharacterCount,
      });

    if (null !== fetchStatus) {
      data.updatePostDataFetch(fetchStatus);
    }

    return filterResult;
  };

  /**
   * Lets add-ons drop strings that do not need translating (see `lmat.pageTranslation.sourceStrings`).
   *
   * @returns {Promise<{total: number, removed: number, remaining: number}>}
   */
  const filterSourceStrings = async () => {
    const entries = select("block-lmatPageTranslation/translate").getTranslationEntries();
    let kept = entries;

    try {
      /**
       * Filter: `lmat.pageTranslation.sourceStrings`
       *
       * Runs once the source is fetched, before any string is translated. Return the entries that still need
       * translating (or a Promise of them); the others are removed from the table and no provider gets them.
       * Supply their translation with `lmat.pageTranslation.translatedString`.
       *
       * @param {Array<{type: string, id: string, source: string}>} entries Entries to translate.
       * @param {Object} context { sourceLang, targetLang, postId, currentPostId, editorType, retranslate }.
       */
      kept = await applyFilters("lmat.pageTranslation.sourceStrings", entries, {
        sourceLang,
        targetLang,
        postId,
        currentPostId,
        editorType,
        retranslate: window.lmatPageTranslationGlobal.retranslate || null,
      });
    } catch (e) {
      // An add-on error must not stop the translation: translate everything.
      kept = entries;
    }

    if (!Array.isArray(kept) || kept.length >= entries.length) {
      return { total: entries.length, removed: 0, remaining: entries.length };
    }

    const keep = new Set(kept.map((entry) => entry && entry.type + "\u0000" + entry.id));
    const removed = entries
      .filter((entry) => !keep.has(entry.type + "\u0000" + entry.id))
      .map((entry) => ({ type: entry.type, id: entry.id }));

    dispatch("block-lmatPageTranslation/translate").removeEntries(removed);

    return { total: entries.length, removed: removed.length, remaining: entries.length - removed.length };
  };

  const updatePostDataFetch = (status) => {
    setPostDataFetchStatus(status);
    setLoading(false);
  };

  const handlePageTranslate = (status) => {
    setPageTranslate(status);
  };

  useEffect(() => {
    if (pageTranslate) {
      const metaFieldBtn = document.querySelector(translateWrpSelector);
      if (metaFieldBtn) {
        metaFieldBtn.disabled = true;
        metaFieldBtn.value = __(
          "Already Translated",
          "translate-words"
        );
      }
    }
  }, [pageTranslate]);

  if (!sourceLang || "" === sourceLang) {
    const metaFieldBtn = document.querySelector(translateWrpSelector);
    if (metaFieldBtn) {
      metaFieldBtn.title = `Parent ${window.lmatPageTranslationGlobal.post_type} may be deleted.`;
      metaFieldBtn.disabled = true;
    }
    return;
  }

  return (
    <>
      {!pageTranslate && sourceLang && "" !== sourceLang && (
        <SettingModal
          contentLoading={loading}
          updatePostDataFetch={updatePostDataFetch}
          postDataFetchStatus={postDataFetchStatus}
          pageTranslate={handlePageTranslate}
          postId={postId}
          currentPostId={currentPostId}
          targetLang={targetLang}
          postType={postType}
          fetchPostData={fetchPostData}
          translatePost={translatePost}
          translateWrpSelector={translateWrpSelector}
          stringModalBodyNotice={StringModalBodyNotice}
        />
      )}
    </>
  );
};

/**
 * Creates a message popup based on the post type and target language.
 * @returns {HTMLElement} The created message popup element.
 */
const createMessagePopup = () => {
  const postType = window.lmatPageTranslationGlobal.post_type;
  const targetLang = window.lmatPageTranslationGlobal.target_lang;
  const targetLangName =
    lmatPageTranslationGlobal.languageObject[targetLang]["name"];
  const magicWandUrl =
    window.lmatPageTranslationGlobal.lmat_url + "admin/assets/images/magic-wand.svg";

  const messagePopup = document.createElement("div");
  messagePopup.id = "lmat-page-translation-modal-open-warning-wrapper";
  messagePopup.innerHTML = `
    <div class="modal-container" style="display: flex">
      <div class="modal-content">
        <div class="modal-header">
          <div class="lmat-page-translation-modal-header-left">
            <img src="${magicWandUrl}" style="width: 20px; height: 20px; margin-right: 5px;" alt="" aria-hidden="true">
            <h3>${wp.i18n.__("AI Translation", "translate-words")}</h3>
          </div>
          <button type="button" class="lmat-page-translation-modal-close modal-close" data-value="no" title="${wp.i18n.__("Close", "translate-words")}" aria-label="${wp.i18n.__("Close", "translate-words")}">&times;</button>
        </div>
        <div class="lmat-page-translation-modal-body">
          <p>${wp.i18n.sprintf(
            wp.i18n.__(
              "Would you like to duplicate your original %s content and have it automatically translated into %s?",
              "translate-words"
            ),
            postType,
            targetLangName
          )}</p>
          <button type="button" class="lmat-page-translation-translate-button button" data-value="yes" id="lmat-page-translation-translate-button">
            <img src="${magicWandUrl}" style="width: 20px; height: 20px; margin-right: 5px; filter: brightness(0) invert(1);" alt="" aria-hidden="true">
            ${wp.i18n.__("Translate Now", "translate-words")}
          </button>
        </div>
        <div class="modal-footer-notice">
          <span class="dashicons dashicons-warning"></span>
          <p><em>${wp.i18n.__(
            "Note: close this popup if you do not want AI translation.",
            "translate-words"
          )}</em></p>
        </div>
      </div>
    </div>`;
  return messagePopup;
};

/**
 * Inserts the message popup into the DOM.
 */
const insertMessagePopup = () => {
  const targetElement = document.getElementById(
    "lmat-page-translation-setting-modal"
  );
  const messagePopup = createMessagePopup();
  document.body.insertBefore(messagePopup, targetElement);
};

/**
 * Whether Elementor page data is ready for single-page translation.
 */
const hasElementorTranslateData = () => {
  const data = window.lmatPageTranslationGlobal?.elementorData;
  if (!data || "" === data || data.length < 1) {
    return false;
  }
  return !!(window.elementor && elementor.elements && elementor.elements.length > 0);
};

/**
 * Mount the page-translation React app once for Elementor.
 */
const mountElementorTranslateApp = () => {
  if (window.lmatElementorTranslateAppMounted) {
    return;
  }
  window.lmatElementorTranslateAppMounted = true;
  init();

  // The WP-admin confirm modal already asked "Translate Now"; SettingModal
  // consumes the localStorage intent and opens the provider modal directly.
  const root = ReactDOM.createRoot(
    document.getElementById("lmat-page-translation-setting-modal")
  );
  root.render(<App />);
};

/**
 * Elementor translate button append
 */
const appendElementorTranslateBtn = () => {
  const translateButtonGroup = jQuery(
    ".MuiButtonGroup-root.MuiButtonGroup-contained"
  ).parent();
  const buttonElement = jQuery(translateButtonGroup).find(
    ".elementor-button.lmat-page-translation-button"
  );
  if (translateButtonGroup.length > 0 && buttonElement.length === 0) {
    const buttonHtml =
      '<button class="elementor-button lmat-page-translation-button" name="lmat_page_translation_meta_box_translate">Translate</button>';
    const buttonElement = jQuery(buttonHtml);

    translateButtonGroup.prepend(buttonElement);

    const enableTranslateButton = () => {
      buttonElement.removeAttr("disabled");
      buttonElement.removeAttr("title");
      mountElementorTranslateApp();
    };

    if (!hasElementorTranslateData()) {
      // Keep lmatElementorConfirmBox intent; data may still be loading.
      buttonElement.attr("disabled", "disabled");
      buttonElement.attr(
        "title",
        "Translation is not available because there is no Elementor data."
      );

      let tries = 0;
      const maxTries = 40; // ~10s at 250ms
      const retryId = setInterval(() => {
        tries += 1;
        if (hasElementorTranslateData()) {
          clearInterval(retryId);
          enableTranslateButton();
          return;
        }
        if (tries >= maxTries) {
          clearInterval(retryId);
        }
      }, 250);
      return;
    }

    enableTranslateButton();
  }
};

if (editorType === "gutenberg") {
  // Render App
  window.addEventListener("load", () => {
    // Append app root wrapper in body
    init();

    const sourceLang = window.lmatPageTranslationGlobal.source_lang;

    const providers = window.lmatPageTranslationGlobal.providers;

    // On an existing post the app opens on request (lmat-page-translation:open), not on load.
    if (sourceLang && "" !== sourceLang && providers.length > 0 && !isExistingPostTranslation()) {
      insertMessagePopup();
    }

    const root = ReactDOM.createRoot(
      document.getElementById("lmat-page-translation-setting-modal")
    );
    root.render(<App />);
  });
}

// Classic editor translate button append
if (editorType === "classic") {
  // Render App
  window.addEventListener("load", () => {
    // Append app root wrapper in body
    init();

    const sourceLang = window.lmatPageTranslationGlobal.source_lang;

    const providers = window.lmatPageTranslationGlobal.providers;

    // On an existing post the app opens on request (lmat-page-translation:open), not on load.
    if (sourceLang && "" !== sourceLang && providers.length > 0 && !isExistingPostTranslation()) {
      insertMessagePopup();
    }

    const root = ReactDOM.createRoot(
      document.getElementById("lmat-page-translation-setting-modal")
    );
    root.render(<App />);
  });
}

/**
 * Existing translation in Elementor: mount the app without the Translate button; it opens on
 * lmat-page-translation:open.
 */
const mountElementorExistingPostApp = () => {
  if (hasElementorTranslateData()) {
    mountElementorTranslateApp();
    return;
  }

  let tries = 0;
  const retryId = setInterval(() => {
    tries += 1;
    if (hasElementorTranslateData()) {
      clearInterval(retryId);
      mountElementorTranslateApp();
    } else if (tries >= 40) {
      clearInterval(retryId);
    }
  }, 250);
};

// Elementor translate button append
if (editorType === "elementor") {
  jQuery(window).on("elementor:init", function () {
    elementor.on("document:loaded", isExistingPostTranslation() ? mountElementorExistingPostApp : appendElementorTranslateBtn);
  });
}

// WPBakery translate button append
if (editorType === "wpbakery") {
  // Render App
  window.addEventListener("load", () => {
    // Append app root wrapper in body
    init();

    const sourceLang = window.lmatPageTranslationGlobal.source_lang;
    const providers = window.lmatPageTranslationGlobal.providers;

    if (sourceLang && "" !== sourceLang && providers.length > 0) {
      insertMessagePopup();
    }

    const root = ReactDOM.createRoot(
      document.getElementById("lmat-page-translation-setting-modal")
    );
    root.render(<App />);
  });
}
