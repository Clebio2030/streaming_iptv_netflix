import {getInfo} from "./user_info"
import {getDns, getOriginalDns, getIsIptveditor} from "./axios"

export function generateUrl (type, id, extension, forceProxy = false){
    // For video URLs, use original DNS (HTTP) instead of converted DNS (HTTPS)
    // This prevents trying to use HTTPS on servers that don't support it
    const originalDns = getOriginalDns();
    let dns = getIsIptveditor()===true ? process.env.REACT_APP_IPTVEDITOR_API : (originalDns || getDns());
    
    const user = getInfo().username;
    const pass = getInfo().password;
    
    let url = `${dns}${type}/${user}/${pass}/${id}.${ getIsIptveditor()===true ? "mp4" : extension}`;
    
    console.log('Generated video URL:', url, '(using original DNS)');
    
    // IMPORTANT: Browsers allow HTTP video in HTTPS pages (passive mixed content)
    // Only use proxy if CORS is explicitly enabled or forced
    // Mixed Content for videos is allowed by default in modern browsers
    
    if (window.cors || forceProxy) {
        console.log('Using proxy for URL:', url, 'Reason:', window.cors ? 'CORS enabled' : 'Force proxy');
        return `${window.location.origin}/proxy.php?url=${encodeURIComponent(url)}`;
    }
    
    // Use direct URL - browsers allow HTTP video in HTTPS pages
    console.log('Using direct URL (passive mixed content allowed for videos):', url);
    return url;
}

export function convertTsToM3u8(ip) {
    let url = ip;
    url = url.replace("/live/","/").replace(/\.ts|\.m3u8/g,"")
    const splitted = url.split("/");

    const id = splitted[splitted.length-1];
    if(isNaN(id))
        return ip;
    const user = splitted[splitted.length-3];
    const pass = splitted[splitted.length-2];
    const domain = splitted.slice(0,splitted.length-3).join("/");

    return domain + "/live/" + user + "/" + pass + "/" + id + ".m3u8";
}

export function catchupUrlGenerator (ip,time, duration){
    let url = ip;
    time = timeConverter(time)
    url = url.replace("/live/","/").replace(/\.ts|\.m3u8/g,"")
    const splitted = url.split("/");

    const id = splitted[splitted.length-1];
    if(isNaN(id))
        return ip;
    const user = splitted[splitted.length-3];
    const pass = splitted[splitted.length-2];
    const domain = splitted.slice(0,splitted.length-3).join("/");

    return domain + "/timeshift/" + user + "/" + pass + "/" + duration + "/" + time.split(":").slice(0,-1).join(":").replace(" ",":") + "/" + id + ".m3u8";
}

const timeConverter = (time) =>{
    const a = new Date(time);
    const year = a.getFullYear();
    const month = a.getMonth()+1;
    const day = a.getDate();
    const hour = a.getHours();
    const min = a.getMinutes();
    const sec = a.getSeconds();

    return year + "-" + (month < 10 ? "0"+month : month) + "-" + (day < 10 ? "0"+day : day) + " " + (hour < 10 ? "0"+hour : hour) + ':' + (min < 10 ? "0"+min : min) + ':' + (sec < 10 ? "0"+sec : sec);
};

export default {generateUrl, catchupUrlGenerator}