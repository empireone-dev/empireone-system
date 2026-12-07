import { configureStore } from "@reduxjs/toolkit";
import appSlice from "@/app/redux/app-slice";
import categoriesSlice from "../redux/categories-slice";
import activitiesSlice from "../redux/activity-slice";
import sitesSlice from "../redux/site-slice";
import ticketsSlice from "../redux/ticket-slice";
import followUpTicketsSlice from "../redux/follow-up-ticket-slice";
import accountSlice from "../redux/account-slice";
import dashboardsSlice from "../redux/dashboard-slice";
import accountingSlice from "../redux/accounting-slice";
import hrSlice from "../redux/hr-slice";
import  engagementSlice  from "../redux/engagement-slice";

const store = configureStore({
    reducer: {
        app: appSlice,
        categories: categoriesSlice,
        activities: activitiesSlice,
        sites: sitesSlice,
        tickets: ticketsSlice,
        followUpTickets: followUpTicketsSlice,
        accounts: accountSlice,
        dashboards: dashboardsSlice,
        accounting: accountingSlice,
        hr: hrSlice,
        engagement:engagementSlice,
    },
});

export const RootState = store.getState;
export const AppDispatch = store.dispatch;

export default store;
