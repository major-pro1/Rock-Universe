// src/components/Navbar.js
import React from "react";
import { Box, Text } from "@chakra-ui/react";

function Navbar() {
  return (
    <Box bg="whiteAlpha.300" p={4} textAlign="center">
      <Text fontSize="xl" fontWeight="bold" color="white">
        Ubicersea Social Platform
      </Text>
    </Box>
  );
}

export default Navbar;
