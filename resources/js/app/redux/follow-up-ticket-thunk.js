import {
    create_follow_up_ticket_service,
    get_follow_up_ticket_service,
    get_follow_up_tickets_service,
} from "../services/follow-up-tickets-service";
import { followUpTicketsSlice } from "./follow-up-ticket-slice";

export function get_follow_up_tickets_thunk(page, signal) {
    return async function (dispatch) {
        const { data } = await get_follow_up_tickets_service(page, signal);
        if (!signal.aborted) dispatch(followUpTicketsSlice.actions.setTickets(data));
    };
}

export function get_follow_up_ticket_thunk(ticket_id) {
    return async function (dispatch) {
        const { data } = await get_follow_up_ticket_service(ticket_id);
        dispatch(followUpTicketsSlice.actions.setTicket(data));
    };
}

export function create_follow_up_ticket_thunk(formData) {
    return async function (dispatch) {
        const { data } = await create_follow_up_ticket_service(formData);
        dispatch(followUpTicketsSlice.actions.ticketCreated(data.ticket_id));
        return data.ticket_id;
    };
}
