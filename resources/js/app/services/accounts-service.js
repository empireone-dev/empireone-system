import axios from "axios";

export function get_user_service() {
    try {
        const result = axios.get("/api/user");
        return result;
    } catch (error) {}
}

export function get_employee_by_employee_id_service(employee_id) {
    try {
        const result = axios.get(
            `https://empireone-hris.com/api/employee/${employee_id}`,
        );
        return result;
    } catch (error) {
        return error;
    }
}

export function send_otp_service(email) {
    try {
        const result = axios.post(`/api/send-otp`, { email: email });
        return result;
    } catch (error) {
        return error;
    }
}

export function verify_otp_service(data) {
    try {
        const result = axios.post(`/api/verify-otp`, data);
        return result;
    } catch (error) {
        return error;
    }
}

export function get_account_by_department_service(data) {
    try {
        const result = axios.get(
            "/api/get_account_by_department?" +
                new URLSearchParams(data).toString(),
        );
        return result;
    } catch (error) {}
}

export function create_accounts_service(data) {
    try {
        const result = axios.post("/api/accounts", data);
        return result;
    } catch (error) {}
}

export function get_accounts_service() {
    try {
        const queryString = window.location.search;
        const hasQuery = queryString.includes("?");
        const separator = hasQuery ? "&" : "?";
        const ticketing_location =
            window.location.pathname.split("/")[3] == "carcar"
                ? "Carcar"
                : window.location.pathname.split("/")[3] == "urdaneta"
                  ? "Urdaneta"
                  : "San Carlos";

        const result = axios.get(
            `/api/accounts${queryString}${separator}location=${ticketing_location}`,
        );
        return result;
    } catch (error) {
        console.error("Failed to fetch accounts:", error);
        throw error; // optional: rethrow for error handling upstream
    }
}

const ACCOUNT_LOCATIONS = ["San Carlos", "Carcar", "Urdaneta"];

// /api/accounts only lists one location per request, so search each and merge.
export async function search_accounts_service(search = "") {
    const results = await Promise.all(
        ACCOUNT_LOCATIONS.map((location) =>
            axios.get(
                "/api/accounts?" +
                    new URLSearchParams({ search, location }).toString(),
            ),
        ),
    );
    return results
        .flatMap((res) => res.data.data)
        .sort((a, b) => a.name.localeCompare(b.name));
}

export async function get_accounts_by_id_service(id) {
    const res = await axios.get("/api/accounts/" + id);
    return res.data;
}

export function delete_accounts_service(id) {
    try {
        const result = axios.delete(`/api/accounts/${id}`);
        return result;
    } catch (error) {}
}

export function update_accounts_service(data) {
    try {
        const result = axios.put(`/api/accounts/${data.id}`, data);
        return result;
    } catch (error) {}
}

export function update_profile_service(data) {
    return axios.put("/api/profile", data);
}

export function update_password_service(data) {
    return axios.put("/api/password", data);
}
