import axios from "axios";

export function search_follow_up_requestors_service(name, signal) {
    return axios.get("/api/follow_up_tickets/requestors", { params: { name }, signal });
}

export function get_follow_up_tickets_service(page, signal) {
    return axios.get("/api/follow_up_tickets", { params: { page }, signal });
}

export function get_follow_up_ticket_service(ticket_id) {
    return axios.get(`/api/follow_up_tickets/${encodeURIComponent(ticket_id)}`);
}

export function create_follow_up_ticket_service(data) {
    return axios.post("/api/follow_up_tickets", data);
}
