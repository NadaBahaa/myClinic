import{c as h,f as o,l as w,i as l,m as g,a as v,j as d,t as f,u as M,r as y}from"./index-DBbFbGNj.js";import{e as N,r as E,v as $}from"./roleNavigation-DdZF-zsv.js";/**
 * @license lucide-react v0.487.0 - ISC
 *
 * This source code is licensed under the ISC license.
 * See the LICENSE file in the root directory of this source tree.
 */const S=[["path",{d:"M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4",key:"ih7n3h"}],["polyline",{points:"7 10 12 15 17 10",key:"2ggqvy"}],["line",{x1:"12",x2:"12",y1:"15",y2:"3",key:"1vk2je"}]],T=h("download",S);/**
 * @license lucide-react v0.487.0 - ISC
 *
 * This source code is licensed under the ISC license.
 * See the LICENSE file in the root directory of this source tree.
 */const j=[["path",{d:"M15 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V7Z",key:"1rqfz7"}],["path",{d:"M14 2v4a2 2 0 0 0 2 2h4",key:"tnqrlb"}],["path",{d:"M8 13h2",key:"yr2amv"}],["path",{d:"M14 13h2",key:"un5t4a"}],["path",{d:"M8 17h2",key:"2yhykz"}],["path",{d:"M14 17h2",key:"10kma7"}]],_=h("file-spreadsheet",j);/**
 * @license lucide-react v0.487.0 - ISC
 *
 * This source code is licensed under the ISC license.
 * See the LICENSE file in the root directory of this source tree.
 */const P=[["path",{d:"M15 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V7Z",key:"1rqfz7"}],["path",{d:"M14 2v4a2 2 0 0 0 2 2h4",key:"tnqrlb"}],["path",{d:"M10 9H8",key:"b1mrlr"}],["path",{d:"M16 13H8",key:"t4e002"}],["path",{d:"M16 17H8",key:"z1uh3a"}]],R=h("file-text",P);/**
 * @license lucide-react v0.487.0 - ISC
 *
 * This source code is licensed under the ISC license.
 * See the LICENSE file in the root directory of this source tree.
 */const A=[["path",{d:"M21.174 6.812a1 1 0 0 0-3.986-3.987L3.842 16.174a2 2 0 0 0-.5.83l-1.321 4.352a.5.5 0 0 0 .623.622l4.353-1.32a2 2 0 0 0 .83-.497z",key:"1a8usu"}]],z=h("pen",A);/**
 * @license lucide-react v0.487.0 - ISC
 *
 * This source code is licensed under the ISC license.
 * See the LICENSE file in the root directory of this source tree.
 */const D=[["circle",{cx:"11",cy:"11",r:"8",key:"4ej97u"}],["path",{d:"m21 21-4.3-4.3",key:"1qie3q"}]],C=h("search",D);/**
 * @license lucide-react v0.487.0 - ISC
 *
 * This source code is licensed under the ISC license.
 * See the LICENSE file in the root directory of this source tree.
 */const L=[["polyline",{points:"22 7 13.5 15.5 8.5 10.5 2 17",key:"126l90"}],["polyline",{points:"16 7 22 7 22 13",key:"kwv8wd"}]],J=h("trending-up",L);/**
 * @license lucide-react v0.487.0 - ISC
 *
 * This source code is licensed under the ISC license.
 * See the LICENSE file in the root directory of this source tree.
 */const F=[["path",{d:"M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4",key:"ih7n3h"}],["polyline",{points:"17 8 12 3 7 8",key:"t8dd8p"}],["line",{x1:"12",x2:"12",y1:"3",y2:"15",key:"widbto"}]],U=h("upload",F),K={async getFiles(e){const t=await o(`/patients/${e}/files`),s=l(t);return Array.isArray(s)?s:[]},async getFile(e,t){const s=await o(`/patients/${e}/files/${t}`);return l(s)},async getSessions(e){const t=await o(`/patient-files/${e}/sessions`),s=l(t);return Array.isArray(s)?s:[]},async createSession(e,t){const s=await o(`/patient-files/${e}/sessions`,{method:"POST",body:t});return l(s)},async updateSession(e,t,s){const a=await o(`/patient-files/${e}/sessions/${t}`,{method:"PUT",body:s});return l(a)},async deleteSession(e,t){await o(`/patient-files/${e}/sessions/${t}`,{method:"DELETE"})},async getPhotos(e){const t=await o(`/patient-files/${e}/photos`),s=l(t);return Array.isArray(s)?s:[]},async uploadPhoto(e,t,s,a,n){const c=new FormData;return c.append("photo",t),c.append("type",s),a&&c.append("notes",a),n&&c.append("session_id",n),w(`/patient-files/${e}/photos`,c)},async deletePhoto(e,t){await o(`/patient-files/${e}/photos/${t}`,{method:"DELETE"})},async getPrescriptions(e){const t=await o(`/patient-files/${e}/prescriptions`),s=l(t);return Array.isArray(s)?s:[]},async createPrescription(e,t){const s=await o(`/patient-files/${e}/prescriptions`,{method:"POST",body:t});return l(s)},async updatePrescription(e,t,s){const a=await o(`/patient-files/${e}/prescriptions/${t}`,{method:"PUT",body:s});return l(a)},async deletePrescription(e,t){await o(`/patient-files/${e}/prescriptions/${t}`,{method:"DELETE"})},async getAttachments(e){const t=await o(`/patient-files/${e}/attachments`),s=l(t);return Array.isArray(s)?s:[]},async uploadAttachment(e,t,s,a){const n=new FormData;return n.append("file",t),s&&n.append("name",s),a&&n.append("session_id",a),w(`/patient-files/${e}/attachments`,n)},async deleteAttachment(e,t){await o(`/patient-files/${e}/attachments/${t}`,{method:"DELETE"})}},x={async template(e){return g(`/data-exchange/${e}/template`)},async export(e){return g(`/data-exchange/${e}/export`)},async import(e,t){const s=new FormData;return s.append("file",t),w(`/data-exchange/${e}/import`,s)}};function V(e,t,s="export.xlsx"){const a=URL.createObjectURL(e),n=document.createElement("a");n.href=a,n.download=t||s,n.click(),URL.revokeObjectURL(a)}function Z({entity:e,canImport:t=!0,onImported:s}){const{t:a}=v(),n=async r=>{try{const{blob:i,filename:m}=r==="template"?await x.template(e):await x.export(e);V(i,m,`${e}-${r}.xlsx`)}catch(i){f.error(i instanceof Error?i.message:"Download failed")}},c=async r=>{var m,u;const i=(m=r.target.files)==null?void 0:m[0];if(r.target.value="",!!i)try{const p=await x.import(e,i);f.success(`Import: ${p.created} created, ${p.updated} updated, ${p.skipped} skipped`),(u=p.errors)!=null&&u.length&&f.error(p.errors.slice(0,3).join(`
`)),s==null||s()}catch(p){f.error(p instanceof Error?p.message:"Import failed")}};return d.jsxs("div",{className:"flex flex-wrap items-center gap-2",children:[d.jsxs("button",{type:"button",onClick:()=>n("template"),className:"flex items-center gap-1.5 px-3 py-2 text-sm border border-gray-300 rounded-lg hover:bg-gray-50",children:[d.jsx(_,{className:"w-4 h-4"}),a("import.template")]}),d.jsxs("button",{type:"button",onClick:()=>n("export"),className:"flex items-center gap-1.5 px-3 py-2 text-sm border border-gray-300 rounded-lg hover:bg-gray-50",children:[d.jsx(T,{className:"w-4 h-4"}),a("import.export")]}),t&&d.jsxs("label",{className:"flex items-center gap-1.5 px-3 py-2 text-sm bg-white border border-pink-200 text-pink-700 rounded-lg hover:bg-pink-50 cursor-pointer",children:[d.jsx(U,{className:"w-4 h-4"}),a("import.import"),d.jsx("input",{type:"file",accept:".xlsx,.xls,.csv",className:"sr-only",onChange:c})]})]})}function B(e){const{user:t}=M(),s=(t==null?void 0:t.moduleVisibility)??{},a=(t==null?void 0:t.permissions)??N(),n=y.useMemo(()=>JSON.stringify(s),[s]),c=y.useMemo(()=>JSON.stringify(a),[a]),r=y.useMemo(()=>JSON.parse(n),[n]),i=y.useMemo(()=>JSON.parse(c),[c]),m=y.useMemo(()=>E(e,r,i),[e,r,i]),u=y.useMemo(()=>$(e,r,i,"sidebar"),[e,r,i]),p=y.useMemo(()=>$(e,r,i,"footer"),[e,r,i]);return{moduleVisibility:r,permissions:i,allTabs:m,sidebarTabs:u,footerTabs:p,isTabVisible:k=>m.some(b=>b.id===k&&b.visible)}}function G(e,t,s){const a=s.map(n=>n.id).join("|");y.useEffect(()=>{const n=a?a.split("|"):[];n.length!==0&&(n.includes(e)||t(n[0]))},[e,t,a])}export{T as D,R as F,z as P,C as S,J as T,U,G as a,Z as b,K as p,B as u};
