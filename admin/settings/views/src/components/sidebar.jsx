import { CircleCheck } from 'lucide-react';
import { useState } from 'react'
import { Container, Button } from "@bsf/force-ui"
import { __ } from '@wordpress/i18n';
import apiFetch from "@wordpress/api-fetch"
import { getNonce } from '../utils'

const Sidebar = () => {
  // LocoAI card state from localized script data: hidden | install | activate | activated
  const [locoaiState, setLocoaiState] = useState(window.lmat_settings?.locoai_plugin_status?.state || 'hidden');
  const [locoaiBusy, setLocoaiBusy] = useState(false);
  const [locoaiError, setLocoaiError] = useState('');
  // True when the installed/active LocoAI is the Pro version.
  const locoaiIsPro = !!window.lmat_settings?.locoai_plugin_status?.is_pro;

  const handleLocoai = async () => {
    setLocoaiBusy(true);
    setLocoaiError('');
    try {
      const response = await apiFetch({
        path: 'lmat/v1/settings/locoai',
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
          'X-WP-Nonce': getNonce()
        }
      });
      if (response?.success === false) {
        // Expected failures (e.g. Loco Translate inactive) come back as 200 with a message.
        setLocoaiError(response?.message || __('Something went wrong. Please try again.', 'translate-words'));
        return;
      }
      if (response?.state === 'activated') {
        // Reload so the LocoAI menu shows up in the admin sidebar right away.
        setLocoaiState('activated');
        window.location.reload();
        return;
      }
      if (response?.state === 'activate') {
        setLocoaiState(response.state);
      } else {
        setLocoaiError(__('LocoAI could not be activated. Please try again.', 'translate-words'));
      }
    } catch (error) {
      setLocoaiError(error?.message || __('Something went wrong. Please try again.', 'translate-words'));
    } finally {
      setLocoaiBusy(false);
    }
  };

  const locoaiButtonLabel = locoaiState === 'activate'
    ? (locoaiBusy ? __('Activating...', 'translate-words') : __('Activate Add-on', 'translate-words'))
    : (locoaiBusy ? __('Installing...', 'translate-words') : __('Install Add-on', 'translate-words'));

  return (
    <>
      <div className='w-full'>
        <div className='lmat-sidebar-stack w-full flex flex-col gap-8 rounded-lg'>
          <Container className='lmat-card lmat-status-card flex flex-col p-6 bg-white'>
            <Container.Item>
              <h2 className='text-lg font-semibold text-gray-900 mb-2'>{__('Auto Translation Status', 'translate-words')}<CircleCheck size={16} aria-hidden='true' /></h2>
              <Container.Item className='lmat-stat-total'>
                <h1 className='text-3xl font-bold text-gray-900 m-0'>{window.lmat_settings?.translations_data?.total_character || 0}</h1>
                <p className='text-sm text-gray-600 m-0'>{__('Total characters translated', 'translate-words')}</p>
              </Container.Item>
            </Container.Item>
            <hr className="w-full border-b-0 border-x-0 border-t border-solid border-t-border-subtle my-1" />
            <Container.Item className='w-full'>
              <Container.Item className='flex flex-col gap-1'>
                <div className='flex justify-between items-center'>
                  <h4 className='text-sm text-gray-700 m-0'>{__('Total Strings', 'translate-words')}</h4>
                  <p className='text-sm font-medium text-gray-900 m-0'>{window.lmat_settings?.translations_data?.total_string || 0}</p>
                </div>
                <div className='flex justify-between items-center'>
                  <h4 className='text-sm text-gray-700 m-0'>{__('Total Pages / Posts', 'translate-words')}</h4>
                  <p className='text-sm font-medium text-gray-900 m-0'>{window.lmat_settings?.translations_data?.total_pages || 0}</p>
                </div>
                <div className='flex justify-between items-center'>
                  <h4 className='text-sm text-gray-700 m-0'>{__('Time Taken', 'translate-words')}</h4>
                  <p className='text-sm font-medium text-gray-900 m-0'>{window.lmat_settings?.translations_data?.total_time || 0}</p>
                </div>
                <div className='lmat-stat-providers flex flex-col gap-2'>
                  <div className='flex flex-col gap-1'>
                    <h4 className='text-sm text-gray-700 m-0 text-nowrap'>{__('Service Providers', 'translate-words')}</h4>
                  </div>
                  <div className='flex flex-wrap gap-2'>
                  {window.lmat_settings?.translations_data?.service_providers?.map((provider, index) => (
                    <span className='text-sm font-medium text-gray-900 m-0 bg-gray-200 px-2 py-1 rounded-md' key={index}>{provider}</span>
                  ))}
                  </div>
                </div>
              </Container.Item>
            </Container.Item>
          </Container>
          {
            locoaiState !== 'hidden' ? (

              <div className='lmat-card lmat-addon-card p-6 bg-white'>
                <h2>{__('Translate Plugins & Themes', 'translate-words')}</h2>
                <hr className="w-full border-b-0 border-x-0 border-t border-solid border-t-border-subtle my-1" />
                <Container.Item className='flex items-center gap-2'>
                  <div style={{ flex: '1 1 auto', minWidth: 0 }}>
                    <h4 className='mt-2 mb-1' style={{ whiteSpace: 'nowrap', overflow: 'hidden', textOverflow: 'ellipsis' }}>{locoaiIsPro ? __('LocoAI – Auto Translate for Loco Translate (Pro)', 'translate-words') : __('LocoAI - Auto Translation for Loco Translate', 'translate-words')}</h4>
                    <p className='text-sm mt-0 mb-3' style={{ color: '#6b7280' }}>{__('Automatically translate installed WordPress plugins and themes using LocoAI.', 'translate-words')}</p>
                    {locoaiState === 'activated' ? (
                      <span className='inline-flex items-center px-3 py-1.5 text-sm font-medium text-gray-900 bg-gray-200 border border-solid border-gray-300 rounded-md cursor-default'>{__('Activated', 'translate-words')}</span>
                    ) : (
                      <>
                        <Button
                          className=""
                          iconPosition="left"
                          size="md"
                          tag="button"
                          type="button"
                          variant="primary"
                          onClick={handleLocoai}
                          disabled={locoaiBusy}
                        >
                          {locoaiButtonLabel}
                        </Button>
                        {locoaiError && (
                          <p className='text-sm text-black mt-2 mb-0' role='alert'>{locoaiError}</p>
                        )}
                      </>
                    )}
                  </div>
                  <div className='flex items-center' style={{ flex: '0 0 auto' }}>
                    <img style={{ width: '64px', height: '64px', objectFit: 'contain' }} src={`${window.lmat_settings_logo_data.logoUrl}loco.png`} alt="Loco translate logo" />
                  </div>
                  <div></div>
                </Container.Item>
              </div>

            ) : null
          }
          <Container className='lmat-card lmat-review-card bg-white flex flex-col gap-4 p-6'>
            <div>
              <h2><a className="no-underline text-black" target="_blank" href="https://wordpress.org/support/plugin/translate-words/reviews/#new-post">{__('Rate Linguator', 'translate-words')}<span className='lmat-review-stars' aria-hidden='true'>★★★★★</span></a></h2>
              <p>{__("We'd love your feedback if this plugin made auto-translations easier for your workflow.", 'translate-words')}</p>
              <a target="_blank" href="https://wordpress.org/support/plugin/translate-words/reviews/#new-post">{__('Submit a Review →', 'translate-words')}</a>
            </div>
          </Container>
        </div>

      </div>
    </>
  )
}

export default Sidebar
