import{r as t}from"./index-DX_LA2vd.js";function e(e,r=300){const[o,s]=t.useState(e);return t.useEffect(()=>{const t=setTimeout(()=>{s(e)},r);return()=>{clearTimeout(t)}},[e,r]),o}export{e as u};
