import { useState } from "react";
import { useSelector } from "react-redux";
import { Link } from "@inertiajs/react";
import { FcUpLeft } from "react-icons/fc";
import { FolderIcon } from "@heroicons/react/24/outline";
import moment from "moment";
import Title from "@/app/_components/title";
import Modal from "@/app/_components/modal";
import HtmlContent from "@/app/_components/html";

function Row({ label, children }) {
    return (
        <tr className="border-b border-gray-100">
            <td className="max-w-0 px-0 py-5 align-top">
                <div className="font-medium text-gray-900">{label}</div>
            </td>
            <td className="py-5 pr-0 pl-8 text-left align-top text-gray-700 sm:table-cell">
                {children ?? "N/A"}
            </td>
        </tr>
    );
}

function fileLabel(file, index) {
    const extension = file.name?.split(".").pop();
    return extension && extension !== file.name
        ? `Attachment ${index + 1} (.${extension})`
        : `Attachment ${index + 1}`;
}

export default function FollowUpTicketDetailSection() {
    const { ticket } = useSelector((store) => store.followUpTickets);
    const [showFiles, setShowFiles] = useState(false);
    const files = ticket?.attachments ?? [];
    // Returns to the list the ticket was opened from: My Tickets (either tab) or Internal Request.
    const backHref = `/users/ticketing/${window.location.pathname.split("/")[3]}${window.location.search}`;

    return (
        <>
            <div className="px-6 w-full">
                <div className="w-full items-center flex-col sm:flex-row justify-between flex gap-10">
                    <Link
                        href={backHref}
                        className="flex gap-3 text-2xl font-semibold text-gray-900 my-3"
                    >
                        <FcUpLeft /> Back
                    </Link>
                    <Title label={`Details - ${ticket.ticket_id}`} />
                </div>
                <div className="mx-auto grid max-w-2xl grid-cols-1 grid-rows-1 items-start gap-x-8 lg:mx-0 lg:max-w-none lg:grid-cols-3">
                    <div className="-mx-4 px-4 py-8 h-[78vh] overflow-auto thin-scrollbar shadow-xs ring-1 ring-gray-900/5 sm:mx-0 sm:rounded-lg sm:px-8 sm:pb-14 lg:col-span-3 xl:px-16 xl:pt-8 xl:pb-20">
                        <table className="w-full text-sm text-left rtl:text-right text-gray-500">
                            <thead className="text-xs text-gray-700 uppercase bg-gray-50">
                                <tr>
                                    <th scope="col" className="px-0 py-3 font-semibold">
                                        Ticket ID:
                                    </th>
                                    <th scope="col" className="py-3 pr-0 pl-8 text-left font-semibold sm:table-cell">
                                        {ticket.ticket_id}
                                    </th>
                                </tr>
                            </thead>
                            <tbody>
                                <Row label="Requestor:">{ticket.requestor?.name}</Row>
                                <Row label="Created by (IT):">{ticket.creator?.name}</Row>
                                <Row label="Assigned To:">{(ticket.assignee ?? ticket.creator)?.name}</Row>
                                <Row label="Department:">{ticket.department}</Row>
                                <Row label="Category:">{ticket.category?.name}</Row>
                                <Row label="Site:">{ticket.site?.name}</Row>
                                <Row label="Station / Room etc.:">{ticket.station}</Row>
                                <Row label="Urgent Type:">{ticket.isUrgent}</Row>
                                <Row label="Schedule:">
                                    {ticket.start && ticket.end
                                        ? `${moment(ticket.start).format("LLL")} - ${moment(ticket.end).format("LLL")}`
                                        : null}
                                </Row>
                                <Row label="Status:">{ticket.status}</Row>
                                {ticket.acknowledged_at && (
                                    <Row label="Acknowledged On:">
                                        {moment(ticket.acknowledged_at).format("LLL")}
                                    </Row>
                                )}
                                <Row label="Date Created:">
                                    {ticket.created_at ? moment(ticket.created_at).format("LLL") : null}
                                </Row>
                                <Row label="Reason for Follow-up:">
                                    <span className="whitespace-pre-wrap">{ticket.follow_up_reason}</span>
                                </Row>
                                <Row label="Details Request:">
                                    <HtmlContent html={ticket.details ?? "N/A"} />
                                </Row>
                                <Row label="Files Uploaded:">
                                    {files.length > 0 ? (
                                        <div className="flex items-center gap-2">
                                            <span>{files.length} file(s) uploaded</span>
                                            <button
                                                type="button"
                                                onClick={() => setShowFiles(true)}
                                                className="hover:text-blue-600 transition-colors"
                                                title="View uploaded files"
                                            >
                                                <FolderIcon className="w-5 h-5" />
                                            </button>
                                        </div>
                                    ) : null}
                                </Row>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <Modal
                isOpen={showFiles}
                onClose={setShowFiles}
                width="max-w-2xl"
                title={`Uploaded Files (${files.length})`}
            >
                <div className="space-y-3">
                    {files.map((file, index) => (
                        <div
                            key={file.url}
                            className="flex items-center justify-between p-3 border rounded-lg hover:bg-gray-50"
                        >
                            <div className="flex items-center gap-3">
                                <FolderIcon className="w-5 h-5 text-gray-500" />
                                <p className="font-medium text-gray-900">{fileLabel(file, index)}</p>
                            </div>
                            <a
                                href={file.url}
                                target="_blank"
                                rel="noopener noreferrer"
                                className="px-4 py-2 bg-blue-600 text-white rounded-md hover:bg-blue-700 transition-colors text-sm"
                            >
                                View File
                            </a>
                        </div>
                    ))}
                </div>
            </Modal>
        </>
    );
}
