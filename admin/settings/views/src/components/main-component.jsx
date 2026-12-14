import { SettingsHeadingContext } from './settings-heading';
//This page is the main ruter from where which tab->Components is mapped
import React from 'react'
import General from './general'
import Sidebar from './sidebar'
import apiFetch from "@wordpress/api-fetch"
import { getNonce } from '../utils'
import { LoaderPinwheel } from "lucide-react"
import { Loader } from "@bsf/force-ui"
import { sprintf,__ } from '@wordpress/i18n'
import TranslationConfig from './translation-config'
import Switcher from './switcher'
import Migration from './migration'
import ServerElement from './server-element.jsx'
//Component mapper for settings page
const ComponentSelector = ({currentPage,data, setData})=>{
  if(currentPage === 'general') return <General data={data} setData={setData} />
  if(currentPage === 'translation') return <TranslationConfig data={data} setData={setData} />
  if(currentPage === 'switcher') return <Switcher data={data} setData={setData} />
  if(currentPage === 'advanced-settings') return <Migration data={data} setData={setData} />
}


const MainComponent = ({ currentPage }) => {
  const [headingHost, setHeadingHost] = React.useState(null)
  const refreshed = ['general', 'translation', 'switcher', 'advanced-settings'].includes(currentPage)
  const [data, setData] = React.useState({}) //General Settings data
  const [loading, setLoading] = React.useState(true) //Loading state tracker
  React.useEffect(() => {
    async function serverCall() {
      //API call for getting general settings           
      const responseData = await apiFetch({
        path: 'lmat/v1/settings',
        method: 'GET',
        'headers': {
          'Content-Type': 'application/json',
          'X-WP-Nonce': getNonce()
        }
      })
      setData(responseData)
      setLoading(false)



    }
    serverCall()
  }, [])

  // Tabs rendered by PHP (see linguator_get_settings_server_tabs()): their notices and content are printed hidden.
  const isServerTab = (window.lmat_settings?.server_tabs || []).includes(currentPage)
  // Server tabs share the refreshed layout so their sidebar matches the other tabs.
  const refreshedLayout = refreshed || isServerTab

  return (
    <>
    {isServerTab && <ServerElement id="lmat-settings-server-notices" className='px-8' />}
    <SettingsHeadingContext.Provider value={refreshed ? headingHost : null}>
    <div className={refreshedLayout ? 'lmat-ui-refresh' : ''}>
    {refreshed && <div ref={setHeadingHost} className='lmat-heading-host' />}
    <div className={refreshedLayout ? 'lmat-settings-layout' : 'lg:flex gap-8 px-8 mt-8'}>
      <div className={refreshedLayout ? 'lmat-settings-main' : 'w-full lg:w-[75%]'}>
        {
          isServerTab ? <ServerElement id="lmat-settings-server-content" /> :
          loading ?
            <div className='flex justify-center gap-4 items-center min-h-[100vh]'>
              <h1>
                <Loader
                  className=""
                  icon={<LoaderPinwheel className="animate-spin" />}
                  size="md"
                  variant="primary"
                /></h1> <h1 className='m-0'>{__("Loading", "translate-words")}</h1>
            </div> :
            <>
              <ComponentSelector currentPage={currentPage} data={data} setData={setData} />
            </>
        }

      </div>
      <div className={refreshedLayout ? 'lmat-settings-sidebar' : 'w-full lg:w-[25%] mt-8 lg:mt-0'}>
        <Sidebar />
      </div>
    </div>
    </div>
    </SettingsHeadingContext.Provider>
    </>
  )
}

export default MainComponent