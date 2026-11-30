import { useEffect, useRef } from 'react'

/**
 * Shows an element that PHP printed hidden on the page (a tab rendered by PHP), by moving it in here.
 * On unmount it is hidden and put back.
 *
 * @param {Object} props
 * @param {string} props.id        ID of the element printed by PHP.
 * @param {string} props.className Class of the wrapper.
 */
const ServerElement = ({ id, className = '' }) => {
  const ref = useRef(null)

  useEffect(() => {
    const element = document.getElementById(id)
    if (element && ref.current) {
      const originalParent = element.parentNode
      ref.current.appendChild(element)
      element.hidden = false

      return () => {
        element.hidden = true
        if (originalParent) {
          originalParent.appendChild(element)
        }
      }
    }
  }, [id])

  return <div ref={ref} className={className} />
}

export default ServerElement
