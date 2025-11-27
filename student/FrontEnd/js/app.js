// src/App.js
import React from "react";
import { Box } from "@chakra-ui/react";
import Navbar from "./components/Navbar";
import Feed from "./components/Feed";
import Footer from "./components/Footer";

function App() {
  return (
    <Box
      minHeight="100vh"
      width="100%"
      bgGradient="linear(to-r, #6a11cb, #2575fc)" // gradient background
      backgroundImage="url('../vision-ui/assets/textures/bg.png')" // optional texture
      backgroundSize="cover"
      backgroundRepeat="no-repeat"
    >
      <Navbar />
      <Feed />
      <Footer />
    </Box>
  );
}

export default App;
