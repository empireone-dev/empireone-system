import React, { useEffect, useState } from "react";
import { Pagination } from "antd";
import { Link } from "@inertiajs/react";
import moment from "moment";
import { FcFinePrint } from "react-icons/fc";
import { useDispatch, useSelector } from "react-redux";
import Table from "@/app/_components/table";
import Skeleton from "@/app/_components/skeleton";
import { followUpTicketsSlice } from "@/app/redux/follow-up-ticket-slice";
import { get_follow_up_tickets_thunk } from "@/app/redux/follow-up-ticket-thunk";

const columns = [
    { header: "Name of Requestor", accessor: "requestor" },
    { header: "Ticket No.", accessor: "ticket_id" },
    { header: "Assigned To", accessor: "assignee" },
    { header: "Department", accessor: "department" },
    { header: "Site", accessor: "site" },
    // { header: "Reason for Follow-up", accessor: "follow_up_reason" },
    { header: "Status", accessor: "status" },
    { header: "Date Created", accessor: "date_created" },
    { header: "Action", accessor: "action" },
];

export default function FollowUpTicketTableSection() {
    const dispatch = useDispatch();
    const { tickets, page, lastCreated } = useSelector((state) => state.followUpTickets);
    const [loading, setLoading] = useState(true);
    const [error, setError] = useState("");
    const [retry, setRetry] = useState(0);

    useEffect(() => {
        const controller = new AbortController();
        setLoading(true);
        setError("");
        dispatch(get_follow_up_tickets_thunk(page, controller.signal))
            .catch(() => {
                if (!controller.signal.aborted) setError("Could not load follow-up tickets.");
            })
            .finally(() => {
                if (!controller.signal.aborted) setLoading(false);
            });
        return () => controller.abort();
    }, [dispatch, page, lastCreated, retry]);

    return (
        <section aria-label="Follow Up Tickets" className="flex flex-col gap-3">
            {loading ? <Skeleton /> : error ? (
                <p role="alert">{error} <button className="underline" onClick={() => setRetry(retry + 1)}>Retry</button></p>
            ) : tickets.data.length === 0 ? (
                <p>No follow-up tickets yet.</p>
            ) : (
                <>
                    <Table columns={columns} data={tickets.data.map((ticket) => ({
                        ...ticket,
                        requestor: ticket.requestor.name,
                        assignee: (ticket.assignee ?? ticket.creator).name,
                        site: ticket.site.name,
                        date_created: moment(ticket.created_at).format("LLL"),
                        action: (
                            <Link
                                href={`/users/ticketing/my_ticket/${ticket.ticket_id}/details?tab=follow_up`}
                                aria-label={`View details of ${ticket.ticket_id}`}
                            >
                                <FcFinePrint className="h-6 w-6" />
                            </Link>
                        ),
                    }))} />
                    <Pagination
                        current={tickets.current_page}
                        total={tickets.total}
                        pageSize={tickets.per_page}
                        showSizeChanger={false}
                        hideOnSinglePage
                        onChange={(value) => dispatch(followUpTicketsSlice.actions.setPage(value))}
                    />
                </>
            )}
        </section>
    );
}
