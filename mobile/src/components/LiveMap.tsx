import { useEffect, useRef } from 'react';
import { WebView } from 'react-native-webview';
import { API_URL } from '../lib/api';

type P = { lat: number; lng: number } | null;

/** Google Maps JS inside a WebView, so the Maps key can come from the admin panel at runtime. */
export function LiveMap({ apiKey, home, walker }: { apiKey: string; home: P; walker: P }) {
  const ref = useRef<any>(null);
  const center = walker ?? home ?? { lat: 19.076, lng: 72.8777 };
  const html = `<!doctype html><html><head><meta name="viewport" content="width=device-width,initial-scale=1"><style>html,body,#m{height:100%;margin:0;border-radius:18px}</style></head><body><div id="m"></div>
<script>
var map,hm,wm;
function init(){map=new google.maps.Map(document.getElementById('m'),{center:${JSON.stringify(center)},zoom:15,disableDefaultUI:true,zoomControl:true});
${home ? `hm=new google.maps.Marker({map:map,position:${JSON.stringify(home)},label:'🏠'});` : ''}
wm=new google.maps.Marker({map:map,label:'🦮'});${walker ? `wm.setPosition(${JSON.stringify(walker)});` : ''}}
window.setWalker=function(p){if(wm&&p){wm.setPosition(p);map.panTo(p);}};
</script>
<script async src="https://maps.googleapis.com/maps/api/js?key=${encodeURIComponent(apiKey)}&callback=init"></script></body></html>`;
  const first = useRef(html);
  useEffect(() => {
    if (walker) ref.current?.injectJavaScript(`window.setWalker(${JSON.stringify(walker)});true;`);
  }, [walker?.lat, walker?.lng]);
  const WV: any = WebView;
  return <WV ref={ref} source={{ html: first.current, baseUrl: API_URL }} originWhitelist={['*']} style={{ borderRadius: 18 }} />;
}
