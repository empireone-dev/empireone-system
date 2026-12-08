import React from "react";
import { CheckCircle, XCircle } from "lucide-react";
import moment from "moment";

export default function AcknowledgedPage({ success, title, message, acknowledged_at }) {
    const Icon = success ? CheckCircle : XCircle;

    return (
        <div className="min-h-screen flex items-center justify-center bg-gray-50 p-4">
            <div className="bg-white rounded-2xl shadow-lg p-8 max-w-md w-full text-center">
                <Icon
                    className={`mx-auto h-16 w-16 ${success ? "text-green-500" : "text-red-500"}`}
                />
                <h1 className="mt-4 text-2xl font-bold text-gray-800">{title}</h1>
                <p className="mt-2 text-gray-600">{message}</p>
                {acknowledged_at && (
                    <p className="mt-2 text-sm text-gray-500">
                        Acknowledged on {moment(acknowledged_at).format("LLL")}
                    </p>
                )}
                <p className="mt-6 text-sm text-gray-500">You can now close this tab.</p>
            </div>
        </div>
    );
}
