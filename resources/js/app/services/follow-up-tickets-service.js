import axios from "axios";

export function get_follow_up_tickets_service(page, signal) {
    return axios.get("/api/follow_up_tickets", { params: { page }, signal });
}

export function create_follow_up_ticket_service(data) {
    return axios.post("/api/follow_up_tickets", data);
}
