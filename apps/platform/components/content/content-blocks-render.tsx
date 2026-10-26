"use client";

import { Render } from "@puckeditor/core";
import { contentBlocksConfig } from "@sabo/content-blocks/config";
import type { PuckData } from "@sabo/content-blocks/types";

/**
 * Public CMS body. Runs Puck's client Render so slot fields (Columns) stay on the
 * client — RSC cannot pass slot components into blocks that also ship in the live editor bundle.
 */
export function ContentBlocksRender({ data }: { data: PuckData }) {
    return <Render config={contentBlocksConfig} data={data} />;
}
