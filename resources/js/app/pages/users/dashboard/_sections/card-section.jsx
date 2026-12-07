import Card from "@/app/_components/card";
import React from "react";
import {
    FcAddDatabase,
    FcApproval,
    FcBarChart,
    FcCancel,
    FcClock,
    FcFeedback,
    FcOvertime,
} from "react-icons/fc";
import { useSelector } from "react-redux";
import CreateTicketSection from "../../ticketing/my_ticket/_sections/create-ticket-section";
import FollowUpTicketSection from "../../ticketing/my_ticket/_sections/follow-up-ticket-section";
import { router } from "@inertiajs/react";

export default function CardSection() {
    const { dashboard } = useSelector((state) => state.dashboards);
    return (
        <div className="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-12 lg:gap-8">
            <div className="flex h-full flex-wrap content-center items-center justify-center gap-2 rounded-lg border p-3 hover:bg-zinc-50/50 active:border-purple-200 lg:col-span-3">
                <CreateTicketSection />
                <FollowUpTicketSection />
            </div>
            <Card
                title="My Ticket Pendings "
                icon={<FcOvertime className="text-5xl" />}
                href="#"
                count={dashboard.my_pending ?? "0"}
                onClick={() => {
                    router.visit(`/users/ticketing/my_ticket?status=Pending`);
                }}
            />
            <Card
                title="My Tickets Closed "
                icon={<FcApproval className="text-5xl" />}
                href="#"
                count={dashboard.my_closed ?? "0"}
                onClick={() => {
                    router.visit(`/users/ticketing/my_ticket?status=Closed`);
                }}
            />
            <Card
                title="My Overall Tickets"
                icon={<FcBarChart className="text-5xl" />}
                href="#"
                count={dashboard.my_overall ?? "0"}
                onClick={() => {
                    router.visit(`/users/ticketing/my_ticket`);
                }}
            />
            <Card
                title="Total Tickets Assigned"
                icon={<FcFeedback className="text-5xl" />}
                href="#"
                count={dashboard.ticket_assigned ?? "0"}
                onClick={() => {
                    router.visit(`/users/ticketing/internal_request?status=Assigned`);
                }}
            />
            <Card
                title="Internal Pending Tickets"
                icon={<FcOvertime className="text-5xl" />}
                href="#"
                count={dashboard.internal_pending ?? "0"}
                onClick={() => {
                    router.visit(`/users/ticketing/internal_request?status=Pending`);
                }}
            />
            <Card
                title="Internal Tickets Closed"
                icon={<FcApproval className="text-5xl" />}
                href="#"
                count={dashboard.internal_closed ?? "0"}
                 onClick={() => {
                    router.visit(`/users/ticketing/internal_request?status=Closed`);
                }}
            />
            <Card
                title="Internal Overall Tickets"
                icon={<FcBarChart className="text-5xl" />}
                href="#"
                count={dashboard.internal_overall ?? "0"}
                 onClick={() => {
                    router.visit(`/users/ticketing/internal_request`);
                }}
            />
        </div>
    );
}
