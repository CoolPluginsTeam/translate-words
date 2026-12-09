import React, { useEffect, useRef } from 'react'

/**
 * Save handlers registered by external provider panels, keyed by provider key: { detail, handler }.
 * A handler is `{ isDirty(): boolean, save(): Promise }`, so the settings screen's Save button can include
 * changes made inside a panel (such as an API key).
 */
const panelSaveHandlers = new Map()

// Listeners told when a panel registers a handler or reports a change.
const panelChangeListeners = new Set()

const notifyPanelChange = () => panelChangeListeners.forEach((listener) => listener())

/**
 * Subscribes to panel changes.
 *
 * @param {Function} listener Called when a panel registers a save handler or reports a change.
 * @return {Function} Unsubscribes the listener.
 */
export const subscribePanelChanges = (listener) => {
    panelChangeListeners.add(listener)
    return () => panelChangeListeners.delete(listener)
}

/**
 * Whether any of the given providers' panels has unsaved changes.
 *
 * @param {string[]} keys Provider keys.
 * @return {boolean}
 */
export const hasDirtyPanels = (keys) => keys.some((key) => {
    const handler = panelSaveHandlers.get(key)?.handler
    return Boolean(handler?.isDirty?.())
})

/**
 * Saves the panels of the given providers that have unsaved changes, one after another.
 *
 * @param {string[]} keys Provider keys.
 * @return {Promise<void>} Rejects with the first panel error.
 */
export const saveDirtyPanels = async (keys) => {
    for (const key of keys) {
        const handler = panelSaveHandlers.get(key)?.handler
        if (handler?.isDirty?.() && 'function' === typeof handler.save) {
            await handler.save()
        }
    }
}

/**
 * Empty element that the plugin which added an external AI provider fills with its own settings panel.
 *
 * Linguator does not know what goes inside. On mount it stores `{ key, container, setConfigured, registerSave,
 * notifyChange }` on the element as `lmatPanel` and fires `lmat:provider-panel-mount` on `document`; on unmount it
 * fires `lmat:provider-panel-unmount`. The other plugin's script mounts into `container` (also when it loads after
 * this element exists, by reading `lmatPanel`) and calls `setConfigured(true|false)` when the provider becomes usable.
 * A panel with its own fields calls `registerSave({ isDirty, save })` so the screen's Save button saves them too
 * (`registerSave(null)` removes it), and `notifyChange()` when its fields change.
 *
 * @param {Object}   props
 * @param {string}   props.providerKey    Provider key from `lmat_external_ai_providers`.
 * @param {Function} props.onStatusChange Receives whether the provider is ready to translate.
 */
const ExternalProviderPanel = ({ providerKey, onStatusChange }) => {
    const containerRef = useRef(null)
    // Kept in a ref so the other plugin's callback always reaches the latest handler.
    const onStatusChangeRef = useRef(onStatusChange)
    onStatusChangeRef.current = onStatusChange

    useEffect(() => {
        const container = containerRef.current
        if (!container) {
            return undefined
        }

        const detail = {
            key: providerKey,
            container,
            setConfigured: (configured) => onStatusChangeRef.current?.(Boolean(configured)),
            registerSave: (handler) => {
                if (handler && 'object' === typeof handler) {
                    panelSaveHandlers.set(providerKey, { detail, handler })
                } else if (panelSaveHandlers.get(providerKey)?.detail === detail) {
                    panelSaveHandlers.delete(providerKey)
                }
                notifyPanelChange()
            },
            notifyChange: notifyPanelChange,
        }
        container.lmatPanel = detail
        document.dispatchEvent(new CustomEvent('lmat:provider-panel-mount', { detail }))

        return () => {
            document.dispatchEvent(new CustomEvent('lmat:provider-panel-unmount', { detail: { key: providerKey, container } }))
            // Only remove the handler this mount registered; a newer mount may have replaced it.
            if (panelSaveHandlers.get(providerKey)?.detail === detail) {
                panelSaveHandlers.delete(providerKey)
                notifyPanelChange()
            }
            delete container.lmatPanel
        }
    }, [providerKey])

    return <div ref={containerRef} className="lmat-external-provider-panel" data-provider={providerKey} />
}

export default ExternalProviderPanel
