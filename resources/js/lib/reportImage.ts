import { toPng } from "html-to-image";

/** Render the report card to a 2x PNG; the self-hosted IBM Plex Sans Arabic @font-face is embedded by html-to-image. */
export async function renderReportPng(node: HTMLElement): Promise<Blob> {
    await document.fonts.ready;

    const dataUrl = await toPng(node, { pixelRatio: 2 });

    return (await fetch(dataUrl)).blob();
}

export function downloadBlob(blob: Blob, filename: string): void {
    const url = URL.createObjectURL(blob);
    const link = document.createElement("a");

    link.href = url;
    link.download = filename;
    link.click();
    URL.revokeObjectURL(url);
}

/** Share the PNG via the OS share sheet when files are supported, else download it. */
export async function shareOrDownload(
    blob: Blob,
    filename: string,
    title: string,
): Promise<void> {
    const file = new File([blob], filename, { type: "image/png" });

    if (navigator.canShare?.({ files: [file] })) {
        try {
            await navigator.share({ files: [file], title });
        } catch (error) {
            // Dismissing the share sheet is not a failure.
            if ((error as Error).name !== "AbortError") {
                downloadBlob(blob, filename);
            }
        }

        return;
    }

    downloadBlob(blob, filename);
}
