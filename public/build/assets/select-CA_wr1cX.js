import{j as e}from"./app-CH-l8vXM.js";function m({label:p,name:a,value:d,register:l,onChange:c,options:x=[],disabled:h=!1,required:u=!1,iconLeft:t,iconRight:s,error:r,multiple:n=!1}){return e.jsxs("div",{className:"w-full",children:[e.jsxs("div",{className:"relative",children:[t&&e.jsx("div",{className:"absolute left-2 top-1/2 -translate-y-1/2 text-gray-500",children:t}),e.jsxs("select",{...l,multiple:n,disabled:h,required:u,value:d,onChange:c??(l==null?void 0:l.onChange),id:a,name:a,className:`peer text-black placeholder-transparent w-full py-2.5 px-5 border bg-white rounded-md focus:outline-none transition-all appearance-none
                        ${t?"pl-10":""}
                        ${s?"pr-10":""}
                        ${r?"border-red-500":""}
                        ${n?"h-32":""}  // Optional: taller for multiple
                    `,children:[!n&&e.jsx("option",{value:"",selected:!0,disabled:!0}),x.map(o=>e.jsx("option",{value:o.value,children:o.label},o.value))]}),e.jsx("label",{htmlFor:a,className:`absolute left-2.5 px-2.5 transition-all bg-white text-sm -top-3
                        peer-placeholder-shown:text-base
                        peer-placeholder-shown:text-gray-500
                        peer-placeholder-shown:top-2.5
                        peer-focus:-top-3
                        peer-focus:text-sm
                        peer-focus:text-blue-600
                    `,children:p}),s&&e.jsx("div",{className:"absolute right-2 top-1/2 -translate-y-1/2 text-gray-500 pointer-events-none",children:s})]}),r&&e.jsx("p",{className:"text-sm text-red-500 mt-1 ml-1",children:r})]})}export{m as S};
