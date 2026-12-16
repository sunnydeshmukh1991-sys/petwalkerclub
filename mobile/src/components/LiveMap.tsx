import { useEffect, useRef, useState } from 'react';
import { Pressable, Text, View } from 'react-native';
import { WebView } from 'react-native-webview';
import { api, API_URL } from '../lib/api';
import { C, F } from '../lib/theme';

type P = { lat: number; lng: number } | null;
type Live = { status: string; poll_seconds: number; distance_km: number; last_id: number; points: { id: number; lat: number; lng: number }[]; walker: { lat: number | null; lng: number | null; at: string | null; seconds_ago: number | null } | null };

/**
 * Owner's live map: Google Maps JS inside a WebView (key comes from the admin panel),
 * polls the server every few seconds, glides the walker marker and draws the route.
 */
export function LiveMap({ apiKey, code, home, live = true, onStatus }: { apiKey: string; code: string; home: P; live?: boolean; onStatus?: (s: string) => void }) {
  const ref = useRef<any>(null);
  const ready = useRef(false);
  const queue = useRef<string[]>([]);
  const lastId = useRef(0);
  const status = useRef<string | null>(null);
  const [info, setInfo] = useState<{ km: number; at: string | null; fresh: boolean }>({ km: 0, at: null, fresh: false });
  const [follow, setFollow] = useState(true);
  const followRef = useRef(true);
  followRef.current = follow;

  const center = home ?? { lat: 19.076, lng: 72.8777 };
  const html = useRef(`<!doctype html><html><head><meta name="viewport" content="width=device-width,initial-scale=1,maximum-scale=1"><style>html,body,#m{height:100%;margin:0}</style></head><body><div id="m"></div>
<script>
var map,wm,line,path=[];
function post(m){window.ReactNativeWebView&&window.ReactNativeWebView.postMessage(m)}
function init(){map=new google.maps.Map(document.getElementById('m'),{center:${JSON.stringify(center)},zoom:16,disableDefaultUI:true,zoomControl:true,gestureHandling:'greedy'});
map.addListener('dragstart',function(){post('drag')});
${home ? `new google.maps.Marker({map:map,position:${JSON.stringify(home)},label:{text:'🏠',fontSize:'22px'},icon:{path:google.maps.SymbolPath.CIRCLE,scale:0}});` : ''}
line=new google.maps.Polyline({map:map,path:[],strokeColor:'#ff5a36',strokeOpacity:.9,strokeWeight:6});
wm=new google.maps.Marker({map:map,label:{text:'🦮',fontSize:'26px'},icon:{path:google.maps.SymbolPath.CIRCLE,scale:18,fillColor:'#ffd34d',fillOpacity:1,strokeColor:'#1d1a2f',strokeWeight:3},zIndex:9});
post('ready');}
function glide(to){var f=wm.getPosition();if(!f){wm.setPosition(to);return}var a={lat:f.lat(),lng:f.lng()},t0=Date.now();(function s(){var k=Math.min(1,(Date.now()-t0)/1200);wm.setPosition({lat:a.lat+(to.lat-a.lat)*k,lng:a.lng+(to.lng-a.lng)*k});if(k<1)requestAnimationFrame(s)})()}
window.update=function(d){if(!map)return;(d.points||[]).forEach(function(p){path.push({lat:+p.lat,lng:+p.lng})});line.setPath(path);
var w=d.walker||(path.length?path[path.length-1]:null);if(!w)return;glide(w);
if(d.fit&&path.length>1){var b=new google.maps.LatLngBounds();path.forEach(function(p){b.extend(p)});b.extend(w);map.fitBounds(b,40)}else if(d.follow)map.panTo(w)};
</script>
<script async src="https://maps.googleapis.com/maps/api/js?key=${encodeURIComponent(apiKey)}&callback=init"></script></body></html>`);

  const send = (d: any) => {
    const js = `window.update(${JSON.stringify(d)});true;`;
    if (ready.current) ref.current?.injectJavaScript(js); else queue.current.push(js);
  };

  useEffect(() => {
    let stop = false;
    let timer: any;
    let first = true;
    const poll = async () => {
      try {
        const r = await api<Live>(`/owner/bookings/${code}/live?after=${lastId.current}`);
        if (stop) return;
        if (status.current && r.status !== status.current) onStatus?.(r.status);
        status.current = r.status;
        lastId.current = r.last_id;
        const w = r.walker?.lat ? { lat: Number(r.walker.lat), lng: Number(r.walker.lng) } : null;
        send({ points: r.points, walker: w, fit: first, follow: followRef.current });
        first = false;
        setInfo({ km: r.distance_km || 0, at: r.walker?.at ?? null, fresh: r.walker?.seconds_ago != null && r.walker.seconds_ago < 60 });
        if (live && ['accepted', 'ongoing'].includes(r.status)) timer = setTimeout(poll, (r.poll_seconds || 5) * 1000);
      } catch {
        if (!stop && live) timer = setTimeout(poll, 10000);
      }
    };
    poll();
    return () => { stop = true; clearTimeout(timer); };
  }, [code, live]);

  const onMessage = (e: any) => {
    const m = e.nativeEvent.data;
    if (m === 'ready') { ready.current = true; queue.current.splice(0).forEach((js) => ref.current?.injectJavaScript(js)); }
    if (m === 'drag') setFollow(false);
  };

  const WV: any = WebView;
  return (
    <View style={{ flex: 1 }}>
      <View style={{ flexDirection: 'row', alignItems: 'center', gap: 8, paddingHorizontal: 8, paddingVertical: 6 }}>
        {live ? <View style={{ width: 10, height: 10, borderRadius: 5, backgroundColor: info.fresh ? C.coral : '#aaa' }} /> : null}
        <Text style={{ fontFamily: F.display, fontSize: 15, color: C.ink, flex: 1 }} numberOfLines={1}>
          {live ? (info.at ? `Live · updated ${info.at}` : 'Waiting for walker location…') : '🗺️ Walk route'}
        </Text>
        {info.km > 0 ? <Text style={{ fontFamily: F.displayMed, fontSize: 13, color: C.ink }}>👣 {info.km.toFixed(2)} km</Text> : null}
      </View>
      <View style={{ flex: 1, borderRadius: 16, overflow: 'hidden' }}>
        <WV ref={ref} source={{ html: html.current, baseUrl: API_URL }} originWhitelist={['*']} onMessage={onMessage} javaScriptEnabled />
        {live && !follow ? (
          <Pressable onPress={() => setFollow(true)} style={{ position: 'absolute', right: 10, bottom: 10, backgroundColor: C.sun, borderWidth: 2, borderColor: C.ink, borderRadius: 999, paddingHorizontal: 12, paddingVertical: 6 }}>
            <Text style={{ fontFamily: F.display, color: C.ink }}>📍 Follow walker</Text>
          </Pressable>
        ) : null}
      </View>
    </View>
  );
}
