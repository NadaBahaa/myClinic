import{c as o,g as t,k as r}from"./index-CtLsNBAj.js";/**
 * @license lucide-react v0.487.0 - ISC
 *
 * This source code is licensed under the ISC license.
 * See the LICENSE file in the root directory of this source tree.
 */const l=[["path",{d:"M3 3v16a2 2 0 0 0 2 2h16",key:"c24i48"}],["path",{d:"M18 17V9",key:"2bz60n"}],["path",{d:"M13 17V5",key:"1frdt8"}],["path",{d:"M8 17v-3",key:"17ska0"}]],m=o("chart-column",l);/**
 * @license lucide-react v0.487.0 - ISC
 *
 * This source code is licensed under the ISC license.
 * See the LICENSE file in the root directory of this source tree.
 */const d=[["path",{d:"M3 12a9 9 0 1 0 9-9 9.75 9.75 0 0 0-6.74 2.74L3 8",key:"1357e3"}],["path",{d:"M3 3v5h5",key:"1xhq8a"}],["path",{d:"M12 7v5l4 2",key:"1fdv2h"}]],w=o("history",d);/**
 * @license lucide-react v0.487.0 - ISC
 *
 * This source code is licensed under the ISC license.
 * See the LICENSE file in the root directory of this source tree.
 */const p=[["path",{d:"M12.22 2h-.44a2 2 0 0 0-2 2v.18a2 2 0 0 1-1 1.73l-.43.25a2 2 0 0 1-2 0l-.15-.08a2 2 0 0 0-2.73.73l-.22.38a2 2 0 0 0 .73 2.73l.15.1a2 2 0 0 1 1 1.72v.51a2 2 0 0 1-1 1.74l-.15.09a2 2 0 0 0-.73 2.73l.22.38a2 2 0 0 0 2.73.73l.15-.08a2 2 0 0 1 2 0l.43.25a2 2 0 0 1 1 1.73V20a2 2 0 0 0 2 2h.44a2 2 0 0 0 2-2v-.18a2 2 0 0 1 1-1.73l.43-.25a2 2 0 0 1 2 0l.15.08a2 2 0 0 0 2.73-.73l.22-.39a2 2 0 0 0-.73-2.73l-.15-.08a2 2 0 0 1-1-1.74v-.5a2 2 0 0 1 1-1.74l.15-.09a2 2 0 0 0 .73-2.73l-.22-.38a2 2 0 0 0-2.73-.73l-.15.08a2 2 0 0 1-2 0l-.43-.25a2 2 0 0 1-1-1.73V4a2 2 0 0 0-2-2z",key:"1qme2f"}],["circle",{cx:"12",cy:"12",r:"3",key:"1v7zrd"}]],u=o("settings",p);/**
 * @license lucide-react v0.487.0 - ISC
 *
 * This source code is licensed under the ISC license.
 * See the LICENSE file in the root directory of this source tree.
 */const y=[["path",{d:"M20 13c0 5-3.5 7.5-7.66 8.95a1 1 0 0 1-.67-.01C7.5 20.5 4 18 4 13V6a1 1 0 0 1 1-1c2 0 4.5-1.2 6.24-2.72a1.17 1.17 0 0 1 1.52 0C14.51 3.81 17 5 19 5a1 1 0 0 1 1 1z",key:"oel41y"}]],f=o("shield",y);function n(){return{showCalendar:!1,showPatients:!1,showDoctors:!1,showServices:!1,showUsers:!1,showSettings:!1,showActivityLog:!1,showReports:!1,showMaterialsTools:!1,showPractitionerTypes:!1}}function i(a){const s=a&&typeof a=="object"?a:{},e=typeof s.permissions=="object"&&s.permissions!==null&&!Array.isArray(s.permissions)?s.permissions:n();return{id:String(s.id??""),name:String(s.name??""),email:String(s.email??""),password:"",role:s.role??"assistant",practitionerTypeId:typeof s.practitionerTypeId=="string"?s.practitionerTypeId:(s.practitionerTypeId===null,void 0),permissions:{...n(),...e}}}const v={async getAll(){const a=await t("/users"),s=r(a);return Array.isArray(s)?s.map(i):[]},async create(a){const s=await t("/users",{method:"POST",body:a});return i(r(s))},async update(a,s){const e={...s};delete e.id,delete e.password,s.password&&s.password.trim()!==""&&(e.password=s.password);const c=await t(`/users/${a}`,{method:"PUT",body:e});return i(r(c))},async resetPassword(a,s,e){await t(`/users/${a}/password`,{method:"PUT",body:{password:s,password_confirmation:e}})},async remove(a){await t(`/users/${a}`,{method:"DELETE"})}};export{m as C,w as H,f as S,u as a,v as u};
