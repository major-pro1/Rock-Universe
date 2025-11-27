// src/index.js
import React from "react";
import ReactDOM from "react-dom/client";
import { ChakraProvider, extendTheme } from "@chakra-ui/react";

// Import Vision UI theme
import { VisionUIThemeProvider } from "../vision-ui/theme";  // adjust path if needed
import App from "./app";

const root = ReactDOM.createRoot(document.getElementById("root"));
root.render(
  <ChakraProvider>
    <VisionUIThemeProvider>
      <App />
    </VisionUIThemeProvider>
  </ChakraProvider>
);
