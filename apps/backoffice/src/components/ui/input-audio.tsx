"use client"

import * as React from "react"
import { Mic } from "lucide-react"
import { cn } from "@app/utils/cn"
import { ReactMic } from "react-mic"

export interface InputAudioProps extends React.InputHTMLAttributes<HTMLInputElement> {
  onAudioRecorded?: (audioBlob: Blob) => void
}

const InputAudio = React.forwardRef<HTMLInputElement, InputAudioProps>(
  ({ className, onAudioRecorded, ...props }, ref) => {
    const [isRecording, setIsRecording] = React.useState(false)

    const handleStartRecording = () => {
      setIsRecording(true)
    }

    const handleStopRecording = () => {
      setIsRecording(false)
    }

    const onStop = (recordedBlob: { blob: Blob; blobURL: string }) => {
      if (onAudioRecorded) {
        onAudioRecorded(recordedBlob.blob)
      }
    }

    return (
      <div className="relative flex">
        <input
          type="text"
          className={cn(
            "flex h-10 w-full rounded-l-md border border-r-0 border-input bg-background px-3 py-2 text-sm ring-offset-background file:border-0 file:bg-transparent file:text-sm file:font-medium placeholder:text-muted-foreground focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-50",
            className,
          )}
          ref={ref}
          {...props}
        />
        <button
          type="button"
          className={cn(
            "h-10 w-10 flex items-center justify-center rounded-r-md border border-l-0 border-input bg-background transition-colors",
            isRecording ? "text-flow-orange" : "text-flow-text-muted hover:text-flow-text hover:bg-muted",
          )}
          onClick={isRecording ? handleStopRecording : handleStartRecording}
          title={isRecording ? "Stop recording" : "Start recording"}
        >
          <Mic className="h-4 w-4" />
        </button>
        <ReactMic record={isRecording} className="hidden" onStop={onStop} mimeType="audio/webm" />
      </div>
    )
  },
)
InputAudio.displayName = "InputAudio"

export { InputAudio }

