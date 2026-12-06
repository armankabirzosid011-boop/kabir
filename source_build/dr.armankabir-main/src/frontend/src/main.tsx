import { QueryClientProvider } from "@tanstack/react-query";
import ReactDOM from "react-dom/client";
import App from "./App";
import { queryClient } from "./lib/queryClient";
import "./index.css";

// ── React Query client ───────────────────────────────────────────────────────
// Stale time: 30s — balance between freshness and unnecessary refetches
// No auto-refetch — data is fetched on demand and on window focus
export { queryClient };

ReactDOM.createRoot(document.getElementById("root")!).render(
  <QueryClientProvider client={queryClient}>
    <App />
  </QueryClientProvider>,
);
