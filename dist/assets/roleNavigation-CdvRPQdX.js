import{c as a}from"./index-CtLsNBAj.js";/**
 * @license lucide-react v0.487.0 - ISC
 *
 * This source code is licensed under the ISC license.
 * See the LICENSE file in the root directory of this source tree.
 */const n=[["line",{x1:"12",x2:"12",y1:"2",y2:"22",key:"7eqyqh"}],["path",{d:"M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6",key:"1b0p4s"}]],h=a("dollar-sign",n);/**
 * @license lucide-react v0.487.0 - ISC
 *
 * This source code is licensed under the ISC license.
 * See the LICENSE file in the root directory of this source tree.
 */const r=[["path",{d:"M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4",key:"1uf3rs"}],["polyline",{points:"16 17 21 12 16 7",key:"1gabdz"}],["line",{x1:"21",x2:"9",y1:"12",y2:"12",key:"1uyos4"}]],b=a("log-out",r);/**
 * @license lucide-react v0.487.0 - ISC
 *
 * This source code is licensed under the ISC license.
 * See the LICENSE file in the root directory of this source tree.
 */const y=[["line",{x1:"4",x2:"20",y1:"12",y2:"12",key:"1e0a9i"}],["line",{x1:"4",x2:"20",y1:"6",y2:"6",key:"1owob3"}],["line",{x1:"4",x2:"20",y1:"18",y2:"18",key:"yk5zj1"}]],w=a("menu",y);/**
 * @license lucide-react v0.487.0 - ISC
 *
 * This source code is licensed under the ISC license.
 * See the LICENSE file in the root directory of this source tree.
 */const d=[["path",{d:"M11 21.73a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73z",key:"1a0edw"}],["path",{d:"M12 22V12",key:"d0xqtd"}],["polyline",{points:"3.29 7 12 12 20.71 7",key:"ousv84"}],["path",{d:"m7.5 4.27 9 5.15",key:"1c824w"}]],f=a("package",d);/**
 * @license lucide-react v0.487.0 - ISC
 *
 * This source code is licensed under the ISC license.
 * See the LICENSE file in the root directory of this source tree.
 */const c=[["path",{d:"M18 6 6 18",key:"1bl5f8"}],["path",{d:"m6 6 12 12",key:"d8bk6v"}]],v=a("x",c),m={admin:[{id:"calendar",label:"Calendar",moduleKey:"calendar",permissionKey:"showCalendar"},{id:"patients-day",label:"Patients of the Day",moduleKey:"patients",permissionKey:"showPatients"},{id:"patients",label:"Patients",moduleKey:"patients",permissionKey:"showPatients"},{id:"doctors",label:"Doctors",moduleKey:"doctors",permissionKey:"showDoctors"},{id:"services",label:"Services",moduleKey:"services",permissionKey:"showServices"},{id:"coupons",label:"Coupons",moduleKey:"services",permissionKey:"showServices"},{id:"materials-tools",label:"Materials & Tools",moduleKey:"materials_tools",permissionKey:"showMaterialsTools"},{id:"practitioner-types",label:"Practitioner Types",moduleKey:"practitioner_types",permissionKey:"showPractitionerTypes"},{id:"users",label:"Users",moduleKey:"users",permissionKey:"showUsers"},{id:"backlog",label:"Activity Log",moduleKey:"activity_log",permissionKey:"showActivityLog"},{id:"reports",label:"Sales & Export",moduleKey:"reports",permissionKey:"showReports"},{id:"notifications",label:"Notifications",moduleKey:"notifications"},{id:"settings",label:"Settings",moduleKey:"settings",permissionKey:"showSettings"}],doctor:[{id:"calendar",label:"My Schedule",moduleKey:"calendar",permissionKey:"showCalendar"},{id:"patients-day",label:"Patients of the Day",moduleKey:"patients",permissionKey:"showPatients"},{id:"confirm-sessions",label:"Confirm sessions",moduleKey:"patients",permissionKey:"showPatients"},{id:"my-patients",label:"My Patients",moduleKey:"patients",permissionKey:"showPatients"},{id:"materials-tools",label:"Materials & Tools",moduleKey:"materials_tools",permissionKey:"showMaterialsTools"}],assistant:[{id:"calendar",label:"Calendar",moduleKey:"calendar",permissionKey:"showCalendar"},{id:"patients-day",label:"Patients of the Day",moduleKey:"patients",permissionKey:"showPatients",placement:"sidebar"},{id:"patients",label:"All Patients",moduleKey:"patients",permissionKey:"showPatients"},{id:"doctors",label:"Doctors",moduleKey:"doctors",permissionKey:"showDoctors"},{id:"services",label:"Services",moduleKey:"services",permissionKey:"showServices"},{id:"coupons",label:"Coupons",moduleKey:"services",permissionKey:"showServices"},{id:"materials-tools",label:"Materials & Tools",moduleKey:"materials_tools",permissionKey:"showMaterialsTools"},{id:"notifications",label:"Notifications",moduleKey:"notifications",placement:"footer"}],accountant:[{id:"reports",label:"Financial Reports",moduleKey:"reports",permissionKey:"showReports"}]},P=["admin","doctor","assistant","accountant"];function k(){return{showCalendar:!1,showPatients:!1,showDoctors:!1,showServices:!1,showUsers:!1,showSettings:!1,showActivityLog:!1,showReports:!1,showMaterialsTools:!1,showPractitionerTypes:!1}}function g(s,i){const t={};for(const e of s){const o=e.enabledForRoles;t[e.key]=o&&i in o?!!o[i]:e.enabled}return t}function p(s,i,t){const e=i[s.moduleKey]!==!1,o=s.permissionKey?!!t[s.permissionKey]:!0;return{...s,visible:e&&o,hiddenByModule:!e,hiddenByPermission:e&&!o}}function u(s,i,t){return m[s].map(e=>p(e,i,t))}function M(s,i,t,e="sidebar"){return u(s,i,t).filter(o=>o.visible?e==="all"?!0:(o.placement??"sidebar")===e:!1)}export{h as D,b as L,w as M,f as P,v as X,P as a,k as e,g as m,u as r,M as v};
