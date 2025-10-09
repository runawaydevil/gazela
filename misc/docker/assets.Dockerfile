# Asset Builder for Development
FROM node:18-alpine

WORKDIR /var/www

# Install dependencies
COPY package*.json ./
RUN npm install

# Copy source files
COPY . .

# Default command for development
CMD ["npm", "run", "dev"]