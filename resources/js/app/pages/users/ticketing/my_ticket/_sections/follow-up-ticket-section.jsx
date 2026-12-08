import React, { useEffect, useRef, useState } from "react";
import { DatePicker, Select as AntSelect, Upload } from "antd";
import { InboxOutlined } from "@ant-design/icons";
import { useForm, Controller } from "react-hook-form";
import dayjs from "dayjs";
import { useDispatch, useSelector } from "react-redux";

import Button from "@/app/_components/button";
import Modal from "@/app/_components/modal";
import Select from "@/app/_components/select";
import Input from "@/app/_components/input";
import TextArea from "@/app/_components/textarea";
import Wysiwyg from "@/app/_components/wysiwyg";
import SwalAlert from "@/app/_components/swal";
import { department_data } from "@/app/lib/department-lib";
import { get_categories_service } from "@/app/services/categories-service";
import { search_accounts_service } from "@/app/services/accounts-service";
import { create_follow_up_ticket_thunk } from "@/app/redux/follow-up-ticket-thunk";

const { Dragger } = Upload;
const { RangePicker } = DatePicker;

const IT_DEPARTMENT = "IT Department";

const blank_form = () => ({
    requestor: null,
    department: "",
    category_id: "",
    site_id: "",
    isUrgent: "",
    station: "",
    details: "",
    follow_up_reason: "",
    files: [],
    date_range: [dayjs(), dayjs().add(3, "day")],
});

export default function FollowUpTicketSection() {
    const dispatch = useDispatch();
    const [open, setOpen] = useState(false);
    const [categories, setCategories] = useState([]);
    const [categoryError, setCategoryError] = useState("");
    const [requestors, setRequestors] = useState([]);
    const [requestorLoading, setRequestorLoading] = useState(false);
    const [requestorError, setRequestorError] = useState("");
    const requestorSearch = useRef({ timer: null, id: 0 });
    const { sites } = useSelector((store) => store.sites);
    const { user } = useSelector((store) => store.accounts);

    const {
        register,
        handleSubmit,
        control,
        setError,
        formState: { errors, isSubmitting },
        reset,
    } = useForm({ defaultValues: blank_form() });

    useEffect(() => {
        if (!open) return;

        let active = true;
        setCategoryError("");
        get_categories_service({ department: IT_DEPARTMENT })
            .then((res) => active && setCategories(res.data))
            .catch(
                () =>
                    active &&
                    setCategoryError(
                        "Could not load IT categories. Close and reopen the form to retry."
                    )
            );
        load_requestors();

        return () => {
            active = false;
            clearTimeout(requestorSearch.current.timer);
            requestorSearch.current.id++;
        };
    }, [open]);

    // The request id drops responses from older searches that arrive late.
    function load_requestors(search = "") {
        clearTimeout(requestorSearch.current.timer);
        const id = ++requestorSearch.current.id;
        const is_latest = () => id === requestorSearch.current.id;

        setRequestorLoading(true);
        setRequestorError("");
        search_accounts_service(search)
            .then((accounts) => is_latest() && setRequestors(accounts))
            .catch(() => {
                if (!is_latest()) return;
                setRequestors([]);
                setRequestorError("Could not load registered users.");
            })
            .finally(() => is_latest() && setRequestorLoading(false));
    }

    function search_requestors(search) {
        clearTimeout(requestorSearch.current.timer);
        requestorSearch.current.timer = setTimeout(
            () => load_requestors(search),
            300
        );
    }

    function close_modal() {
        reset(blank_form());
        setOpen(false);
    }

    async function submit_data({ requestor, date_range, files, ...fields }) {
        const data = new FormData();
        Object.entries(fields).forEach(([key, value]) => data.append(key, value));
        data.append("requestor_id", requestor.value);
        data.append("start", date_range[0].format("YYYY-MM-DD HH:mm:ss"));
        data.append("end", date_range[1].format("YYYY-MM-DD HH:mm:ss"));
        files.forEach((file) => data.append("files[]", file.originFileObj));

        let ticketId;
        try {
            ticketId = await dispatch(create_follow_up_ticket_thunk(data));
        } catch (error) {
            const validation = error.response?.data?.errors;
            const fieldNames = { requestor_id: "requestor", start: "date_range", end: "date_range" };
            if (validation) {
                for (const [key, messages] of Object.entries(validation)) {
                    const name = fieldNames[key] ?? key.split(".")[0];
                    setError(name, { type: "server", message: messages[0] });
                }
            } else {
                setError("root.server", {
                    message: error.response?.status === 403
                        ? "Only IT staff can create follow-up tickets."
                        : error.response?.status === 502
                        ? "The follow-up ticket was not created because the acknowledgement email could not be sent. Please try again."
                        : "Could not save the follow-up ticket. Check your connection and try again.",
                });
            }
            return;
        }

        close_modal();
        await SwalAlert({
            type: "success",
            title: `Follow-up ticket ${ticketId} created. An acknowledgement email was sent to the requestor.`,
        });
    }

    if (user?.department !== IT_DEPARTMENT) return null;

    return (
        <>
            <Button  onClick={() => setOpen(true)}>
                Follow Up Ticket
            </Button>
            <Modal
                width="max-w-6xl"
                isOpen={open}
                onClose={close_modal}
                title="Follow Up Ticket"
            >
                <form
                    onSubmit={handleSubmit(submit_data)}
                    className="flex flex-col gap-4"
                >
                    <div className="flex flex-1 gap-4">
                        <div className="w-5/12 flex flex-col gap-4">
                            <div>
                                <Controller
                                    control={control}
                                    name="requestor"
                                    rules={{
                                        required: "This field is required",
                                    }}
                                    render={({ field }) => (
                                        <AntSelect
                                            id="requestor"
                                            size="large"
                                            variant="borderless"
                                            className={`w-full !h-[46px] rounded-md border bg-white [&_input]:!ring-0 ${
                                                errors?.requestor
                                                    ? "border-red-500"
                                                    : "border-gray-900"
                                            }`}
                                            placeholder="Requestor"
                                            showSearch
                                            allowClear
                                            labelInValue
                                            filterOption={false}
                                            loading={requestorLoading}
                                            options={requestors.map((res) => ({
                                                label: res.name,
                                                value: res.id,
                                            }))}
                                            notFoundContent={
                                                requestorLoading
                                                    ? "Searching..."
                                                    : "No registered user found"
                                            }
                                            onSearch={search_requestors}
                                            onChange={(option) => {
                                                field.onChange(option ?? null);
                                                load_requestors();
                                            }}
                                            onBlur={field.onBlur}
                                            value={field.value}
                                        />
                                    )}
                                />
                                {(errors?.requestor || requestorError) && (
                                    <p className="text-sm text-red-500 mt-1 ml-1">
                                        {errors?.requestor?.message ||
                                            requestorError}
                                    </p>
                                )}
                            </div>
                            <Select
                                label="Department"
                                name="department"
                                options={department_data}
                                error={errors?.department?.message}
                                register={register("department", {
                                    required: "This field is required",
                                })}
                            />
                            <Select
                                label="Category"
                                name="category_id"
                                options={categories.map((res) => ({
                                    label: res.name,
                                    value: res.id,
                                }))}
                                error={
                                    errors?.category_id?.message ||
                                    categoryError
                                }
                                register={register("category_id", {
                                    required: "This field is required",
                                })}
                            />

                            <Select
                                label="Site"
                                name="site_id"
                                options={[...sites]
                                    .sort((a, b) =>
                                        a.name.localeCompare(b.name)
                                    )
                                    .map((res) => ({
                                        label: res.name,
                                        value: res.id,
                                    }))}
                                error={errors?.site_id?.message}
                                register={register("site_id", {
                                    required: "This field is required",
                                })}
                            />

                            <Select
                                label="Urgent Type"
                                name="isUrgent"
                                options={[
                                    {
                                        label: "Low Priority",
                                        value: "Low Priority",
                                    },
                                    {
                                        label: "Medium Priority",
                                        value: "Medium Priority",
                                    },
                                    {
                                        label: "High Priority",
                                        value: "High Priority",
                                    },
                                ]}
                                error={errors?.isUrgent?.message}
                                register={register("isUrgent", {
                                    required: "This field is required",
                                })}
                            />

                            <Input
                                label="Station/Room etc."
                                type="text"
                                name="station"
                                error={errors?.station?.message}
                                register={register("station", {
                                    required: "This field is required",
                                })}
                            />
                            <div>
                                <Controller
                                    control={control}
                                    name="date_range"
                                    rules={{
                                        required: "Please select a date range",
                                    }}
                                    render={({ field }) => (
                                        <RangePicker
                                            size="large"
                                            className="w-full border border-gray-900"
                                            showTime
                                            onChange={field.onChange}
                                            value={field.value}
                                            disabledDate={(current) =>
                                                current &&
                                                current < dayjs().startOf("day")
                                            }
                                        />
                                    )}
                                />
                                {errors?.date_range && (
                                    <p className="text-sm text-red-600 mt-1">
                                        {errors.date_range.message}
                                    </p>
                                )}
                            </div>
                            <div className="overflow-auto">
                                <Controller
                                    name="files"
                                    control={control}
                                    render={({ field }) => (
                                        <Dragger
                                            height={150}
                                            beforeUpload={() => false}
                                            multiple
                                            onChange={(info) =>
                                                field.onChange(info.fileList)
                                            }
                                            fileList={field.value}
                                        >
                                            <p className="ant-upload-drag-icon">
                                                <InboxOutlined />
                                            </p>
                                            <p className="ant-upload-text">
                                                Click or drag file to this area
                                                to upload
                                            </p>
                                        </Dragger>
                                    )}
                                />
                                {errors.files && <p className="text-sm text-red-600">{errors.files.message}</p>}
                            </div>
                        </div>

                        <div className="flex-1 flex flex-col gap-4">
                            <Controller
                                name="details"
                                control={control}
                                rules={{ required: "Details is required" }}
                                render={({ field }) => (
                                    <Wysiwyg
                                        label="Details Request"
                                        value={field.value}
                                        onChange={field.onChange}
                                        error={errors?.details?.message}
                                    />
                                )}
                            />
                            <TextArea
                                label="Reason for Follow-up"
                                name="follow_up_reason"
                                error={errors?.follow_up_reason?.message}
                                register={register("follow_up_reason", {
                                    required: "This field is required",
                                })}
                            />
                        </div>
                    </div>

                    {errors.root?.server && (
                        <p role="alert" className="text-sm text-red-600">{errors.root.server.message}</p>
                    )}
                    <Button
                        type="submit"
                        loading={isSubmitting}
                        disabled={isSubmitting}
                    >
                        SUBMIT FOLLOW UP TICKET
                    </Button>
                </form>
            </Modal>
        </>
    );
}
