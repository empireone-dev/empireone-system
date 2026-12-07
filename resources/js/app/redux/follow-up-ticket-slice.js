import { createSlice } from "@reduxjs/toolkit";

export const followUpTicketsSlice = createSlice({
    name: "followUpTickets",
    initialState: { tickets: null, page: 1, lastCreated: null },
    reducers: {
        setTickets(state, action) {
            state.tickets = action.payload;
        },
        setPage(state, action) {
            state.page = action.payload;
        },
        ticketCreated(state, action) {
            state.lastCreated = action.payload;
            state.page = 1;
        },
    },
});

export default followUpTicketsSlice.reducer;
