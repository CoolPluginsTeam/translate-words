import React, { createContext, useContext } from 'react';
import { createPortal } from 'react-dom';

export const SettingsHeadingContext = createContext(null);

// A shared presentation slot keeps each tab's existing save button and handler.
export default function SettingsHeading({ children, description }) {
    const host = useContext(SettingsHeadingContext);
    const content = <div className="lmat-page-heading"><div className="lmat-page-heading-row">{children}</div>{description && <p>{description}</p>}</div>;
    return host ? createPortal(content, host) : content;
}
