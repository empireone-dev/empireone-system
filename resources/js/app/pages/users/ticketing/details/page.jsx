import React, { useEffect, useState } from "react";
import DetailsSection from "./_sections/details-section";
import FollowUpTicketDetailSection from "./_sections/follow-up-ticket-detail-section";
import store from "@/app/store/store";
import { get_tickets_by_id_thunk } from "@/app/redux/ticket-thunk";
import { get_follow_up_ticket_thunk } from "@/app/redux/follow-up-ticket-thunk";
import { ticket_id } from "@/app/lib/search-lib";
import Skeleton from "@/app/_components/skeleton";
import Layout from "../../layout";
import { useSelector } from "react-redux";

export default function Page() {
    const { load } = useSelector((store) => store.app);
    const [loading, setLoading] = useState(true);
    const [notFound, setNotFound] = useState(false);
    const isFollowUp = ticket_id()?.startsWith("IT-FU");

    useEffect(() => {
        async function get_data(params) {
            if (isFollowUp) {
                try {
                    await store.dispatch(get_follow_up_ticket_thunk(ticket_id()));
                } catch {
                    setNotFound(true);
                }
            } else {
                await store.dispatch(get_tickets_by_id_thunk(ticket_id()));
            }
            setLoading(false);
        }
        get_data();
    }, [load]);


    return (
        <Layout>
            {loading ? (
                <>
                    <Skeleton />
                    <Skeleton />
                    <Skeleton />
                    <Skeleton />
                </>
            ) : notFound ? (
                <p role="alert" className="px-6">
                    Follow-up ticket not found.
                </p>
            ) : isFollowUp ? (
                <FollowUpTicketDetailSection />
            ) : (
                <DetailsSection />
            )}
        </Layout>
    );
}
